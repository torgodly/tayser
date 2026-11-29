<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Billing\RecordMerchantPayment;
use App\Actions\Billing\ReportMerchantPayment;
use App\Actions\Billing\VerifyMerchantPayment;
use App\Data\Billing\MerchantPaymentDetails;
use App\Enums\Billing\PaymentMethod;
use App\Enums\Ledger\LedgerAccountCode;
use App\Models\JournalLine;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * End-to-end journeys through the actions and the scheduled commands only (no HTTP): moving the
 * clock to Tripoli moments, running the day's jobs, and reading the three ledger books back.
 */
final class Journeys
{
    /**
     * Moves the clock to a Tripoli moment and runs the scheduled commands due then.
     */
    public static function day(string $tripoliMoment, string ...$commands): void
    {
        Date::setTestNow(CarbonImmutable::parse($tripoliMoment, 'Africa/Tripoli')->utc());

        foreach ($commands as $command) {
            Artisan::call($command);
        }
    }

    /**
     * Each book's debit and credit totals: [book => [debit, credit]] for every book that posted.
     *
     * @return array<string, array{int, int}>
     */
    public static function bookTotals(): array
    {
        return DB::table('journal_lines')->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->selectRaw('ledger_accounts.book_type, ledger_accounts.book_id, sum(debit_amount) as debit, sum(credit_amount) as credit')
            ->groupBy('ledger_accounts.book_type', 'ledger_accounts.book_id')->get()
            ->mapWithKeys(fn (object $row): array => ["{$row->book_type}:{$row->book_id}" => [(int) $row->debit, (int) $row->credit]])->all();
    }

    /**
     * Whether every book's trial balance nets to zero, the given book types all posted, and the
     * intermediate and clearing accounts agree across the books (wave 3 L5, see mirrorBreaks()).
     */
    public static function booksBalance(string ...$bookTypes): bool
    {
        $totals = self::bookTotals();
        $posted = array_unique(array_map(fn (string $book): string => explode(':', $book)[0], array_keys($totals)));

        return array_diff($bookTypes, $posted) === []
            && array_filter($totals, fn (array $sides): bool => $sides[0] !== $sides[1]) === []
            && self::mirrorBreaks() === [];
    }

    /**
     * The intermediate and clearing accounts that disagree, per pair, with the account mirroring
     * them in the other book (empty when all agree), at any point of a journey:
     * - a merchant's receivable from a bank (1113) and that bank's deduction clearing for it (2202);
     * - a merchant's share accrued and payable (2112, 2113) and Tayser's unbilled and invoiced
     *   receivable from it (1311, 1312);
     * - each bank's memorandum pair (1291 + 2291 nets to zero), and a customer's overdue
     *   installments at the merchants (1112) and arrears at the banks (1291).
     *
     * @return array<string, int> each broken pair and its net
     */
    public static function mirrorBreaks(): array
    {
        $nets = [];

        foreach (self::balancesByCounterparty() as $row) {
            [$book, $code, $party] = [$row->book_type.':'.$row->book_id, $row->code, $row->counterparty_type.':'.$row->counterparty_id];
            $pair = match (true) {
                $code === '1113' => "receivable:{$book}|{$party}",
                $code === '2202' => "receivable:{$party}|{$book}",
                in_array($code, ['2112', '2113'], true) => "share:{$book}",
                in_array($code, ['1311', '1312'], true) => "share:{$party}",
                in_array($code, ['1291', '2291'], true) => "memorandum:{$book}",
                default => null,
            };
            $arrears = match ($code) {
                '1112' => "arrears:{$party}",
                '1291' => "arrears:{$party}",
                default => null,
            };

            foreach (array_filter([$pair, $arrears]) as $key) {
                $nets[$key] = ($nets[$key] ?? 0) + ($code === '1291' && $key === $arrears ? -$row->balance : $row->balance);
            }
        }

        return array_filter($nets, fn (int $net): bool => $net !== 0);
    }

    /**
     * @return list<object{book_type: string, book_id: int, code: string, counterparty_type: string|null, counterparty_id: int|null, balance: int}>
     */
    private static function balancesByCounterparty(): array
    {
        return DB::table('journal_lines')->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->whereIn('ledger_accounts.code', ['1112', '1113', '2112', '2113', '1291', '2202', '2291', '1311', '1312'])
            ->selectRaw('ledger_accounts.book_type, ledger_accounts.book_id, ledger_accounts.code, journal_lines.counterparty_type, journal_lines.counterparty_id, sum(debit_amount - credit_amount) as balance')
            ->groupBy('ledger_accounts.book_type', 'ledger_accounts.book_id', 'ledger_accounts.code', 'journal_lines.counterparty_type', 'journal_lines.counterparty_id')
            ->get()->map(function (object $row): object {
                $row->balance = (int) $row->balance;
                $row->code = (string) $row->code;

                return $row;
            })->all();
    }

    /**
     * A counterparty's balance (debit − credit) on the given accounts.
     */
    public static function balanceOf(Model $counterparty, LedgerAccountCode ...$codes): int
    {
        return (int) JournalLine::query()->whereMorphedTo('counterparty', $counterparty)
            ->whereHas('account', fn ($account) => $account->whereIn('code', $codes))
            ->selectRaw('coalesce(sum(debit_amount - credit_amount), 0) as balance')->value('balance');
    }

    /**
     * An account's balance (debit − credit) in one book.
     */
    public static function accountBalance(Model $book, LedgerAccountCode $code): int
    {
        return (int) JournalLine::query()->whereHas('account', fn ($account) => $account->whereMorphedTo('book', $book)->where('code', $code))
            ->selectRaw('coalesce(sum(debit_amount - credit_amount), 0) as balance')->value('balance');
    }

    /**
     * Pays every open invoice of the store in full: finance records the transfer (verified at
     * once), or, given the owner, the owner reports it («دفعت») and finance verifies it (GS8).
     */
    public static function payOpenInvoices(User $finance, Merchant $merchant, string $paidOn, ?User $owner = null): int
    {
        $paid = 0;

        foreach ($merchant->tayserInvoices()->open()->orderBy('period_start')->get() as $invoice) {
            /** @var TayserInvoice $invoice */
            $details = new MerchantPaymentDetails(
                $merchant, $invoice->remaining(), PaymentMethod::Transfer, CarbonImmutable::parse($paidOn, 'Africa/Tripoli'), "TR-{$invoice->reference}", $invoice,
            );
            $owner === null ? RecordMerchantPayment::run($finance, $details) : VerifyMerchantPayment::run($finance, ReportMerchantPayment::run($owner, $details));
            $paid++;
        }

        return $paid;
    }
}
