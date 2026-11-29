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
     * Whether every book's trial balance nets to zero and the given book types all posted.
     */
    public static function booksBalance(string ...$bookTypes): bool
    {
        $totals = self::bookTotals();
        $posted = array_unique(array_map(fn (string $book): string => explode(':', $book)[0], array_keys($totals)));

        return array_diff($bookTypes, $posted) === []
            && array_filter($totals, fn (array $sides): bool => $sides[0] !== $sides[1]) === [];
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
