<?php

declare(strict_types=1);

use App\Actions\Ledger\BuildAccountStatement;
use App\Actions\Ledger\BuildReceivablesAging;
use App\Actions\Ledger\BuildTrialBalance;
use App\Actions\Ledger\OpenLedgerBook;
use App\Actions\Ledger\PostLedgerEvent;
use App\Data\Ledger\Events\InstallmentEvent;
use App\Data\Ledger\Events\SaleEvent;
use App\Data\Ledger\LedgerPeriod;
use App\Data\Ledger\StatementLine;
use App\Data\Ledger\StatementQuery;
use App\Data\Ledger\TrialBalanceRow;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\AgingBucket;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Ledger\SaleType;
use App\Models\Bank;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Support\Ledger\LedgerPostings;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeLedgerSource;

beforeEach(function (): void {
    $this->merchant = Merchant::factory()->create();
    $this->bank = Bank::factory()->create();
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->customerA = FakeLedgerSource::record('customer A');
    $this->customerB = FakeLedgerSource::record('customer B');
    $this->at = fn (string $day): CarbonImmutable => CarbonImmutable::parse("{$day} 10:00", 'Africa/Tripoli');
    $this->sell = fn (string $amount, string $day, FakeLedgerSource $customer): array => PostLedgerEvent::run(LedgerPostings::sale(
        new SaleEvent($this->merchant, FakeLedgerSource::record(), SaleType::Installment, Lyd::of($amount), ($this->at)($day), $customer),
    ));
    $this->deduct = fn (string $amount, string $day, FakeLedgerSource $customer): array => PostLedgerEvent::run(LedgerPostings::installmentDeducted(
        new InstallmentEvent($this->merchant, $this->bank, FakeLedgerSource::record(), Lyd::of($amount), ($this->at)($day), $customer),
    ));

    ($this->sell)('1,000.00', '2026-09-01', $this->customerA);
    ($this->sell)('500.00', '2026-10-15', $this->customerB);
    ($this->deduct)('300.00', '2026-11-10', $this->customerA);
    ($this->sell)('200.00', '2026-11-20', $this->customerA);

    $this->receivables = $this->merchant->ledgerAccounts()->where('code', A::CustomerReceivables)->sole();
    $this->statement = fn (LedgerPeriod $period = new LedgerPeriod, ?FakeLedgerSource $counterparty = null, int $page = 1, int $perPage = 50) => BuildAccountStatement::run(
        $this->owner, new StatementQuery($this->receivables, $period, $counterparty, $page, $perPage),
    );
});

/**
 * @return list<array{int, int, int}> debit, credit and running balance in dirham
 */
function statementRows(iterable $lines): array
{
    $rows = [];

    foreach ($lines as $row) {
        /** @var StatementLine $row */
        $rows[] = [$row->line->debit_amount, $row->line->credit_amount, $row->balance->dirham()];
    }

    return $rows;
}

describe('account statement', function (): void {
    it('lists every line in posting order with a running balance', function (): void {
        $statement = ($this->statement)();

        expect(statementRows($statement->lines))->toBe([
            [1_000_000, 0, 1_000_000], [500_000, 0, 1_500_000], [0, 300_000, 1_200_000], [200_000, 0, 1_400_000],
        ])
            ->and($statement->openingBalance->isZero())->toBeTrue()
            ->and($statement->closingBalance->format())->toBe('1,400.00 د.ل');
    });

    it('filters a Tripoli month and brings the earlier balance forward', function (): void {
        $statement = ($this->statement)(LedgerPeriod::month(($this->at)('2026-11-15')));

        expect($statement->openingBalance->format())->toBe('1,500.00 د.ل')
            ->and(statementRows($statement->lines))->toBe([[0, 300_000, 1_200_000], [200_000, 0, 1_400_000]])
            ->and($statement->periodDebit->format())->toBe('200.00 د.ل')
            ->and($statement->periodCredit->format())->toBe('300.00 د.ل')
            ->and($statement->closingBalance->format())->toBe('1,400.00 د.ل');
    });

    it('keeps the running balance exact on later pages', function (): void {
        $page = ($this->statement)(page: 2, perPage: 3);

        expect(statementRows($page->lines))->toBe([[200_000, 0, 1_400_000]])
            ->and($page->lines->total())->toBe(4)
            ->and($page->lines->lastPage())->toBe(2);
    });

    it('reads one counterparty\'s lines only', function (): void {
        expect(statementRows(($this->statement)(counterparty: $this->customerA)->lines))
            ->toBe([[1_000_000, 0, 1_000_000], [0, 300_000, 700_000], [200_000, 0, 900_000]]);
    });

    it('runs a fixed number of queries whatever the number of lines', function (): void {
        ($this->statement)(); // Warm the permission cache.
        DB::flushQueryLog();
        DB::enableQueryLog();
        ($this->statement)();
        $few = count(DB::getQueryLog());

        foreach (range(1, 15) as $day) {
            ($this->sell)('10.00', sprintf('2026-11-%02d', $day), $this->customerB);
        }

        DB::flushQueryLog();
        ($this->statement)();

        expect(count(DB::getQueryLog()))->toBe($few);
    });

    it('shows an empty statement for an account with no lines', function (): void {
        $empty = BuildAccountStatement::run($this->owner, new StatementQuery($this->merchant->ledgerAccounts()->where('code', A::CashWithDrivers)->sole()));

        expect($empty->lines->total())->toBe(0)->and($empty->closingBalance->isZero())->toBeTrue();
    });
});

describe('trial balance', function (): void {
    it('balances, with every account of the chart', function (): void {
        $trialBalance = BuildTrialBalance::run($this->owner, $this->merchant, ($this->at)('2026-12-01'));
        $rows = collect($trialBalance->rows)->keyBy(fn (TrialBalanceRow $row): string => $row->account->code->value);

        expect($trialBalance->rows)->toHaveCount(15) // with 1115 receivable from drivers
            ->and($trialBalance->isBalanced())->toBeTrue()
            ->and($trialBalance->totalDebit()->format())->toBe('1,700.00 د.ل')
            ->and($rows['1111']->debitBalance()->format())->toBe('1,400.00 د.ل')
            ->and($rows['1113']->debitBalance()->format())->toBe('300.00 د.ل')
            ->and($rows['2111']->creditBalance()->format())->toBe('1,700.00 د.ل')
            ->and($rows['2111']->balance()->format())->toBe('1,700.00 د.ل')
            ->and($rows['1101']->balance()->isZero())->toBeTrue();
    });

    it('stops at the given instant', function (): void {
        $trialBalance = BuildTrialBalance::run($this->owner, $this->merchant, ($this->at)('2026-11-01'));

        expect($trialBalance->totalDebit()->format())->toBe('1,500.00 د.ل')->and($trialBalance->isBalanced())->toBeTrue();
    });

    it('keeps the bank\'s book apart', function (): void {
        $bankRows = collect(OpenLedgerBook::run($this->bank))->map(fn (LedgerAccount $account): string => $account->code->value)->all();

        expect($bankRows)->toBe(['1201', '1291', '2201', '2202', '2203', '2291', '5219']);
    });
});

describe('aging', function (): void {
    it('ages open receivables per customer, settling the oldest first', function (): void {
        $aging = BuildReceivablesAging::run($this->owner, $this->receivables, ($this->at)('2026-12-10'));
        $byCustomer = collect($aging->rows)->keyBy(fn ($row): string => $row->counterparty?->getAttribute('label'));

        expect($byCustomer['customer A']->bucket(AgingBucket::Over90)->format())->toBe('700.00 د.ل')
            ->and($byCustomer['customer A']->bucket(AgingBucket::UpTo30)->format())->toBe('200.00 د.ل')
            ->and($byCustomer['customer B']->bucket(AgingBucket::From31To60)->format())->toBe('500.00 د.ل')
            ->and($aging->bucketTotal(AgingBucket::From61To90)->isZero())->toBeTrue()
            ->and($aging->total()->format())->toBe('1,400.00 د.ل');
    });

    it('drops fully settled customers and keeps credits for later debits', function (): void {
        ($this->deduct)('1,500.00', '2026-12-01', $this->customerA); // 600.00 more than A owes.
        ($this->sell)('100.00', '2026-12-05', $this->customerA);

        $aging = BuildReceivablesAging::run($this->owner, $this->receivables, ($this->at)('2026-12-10'));

        expect($aging->rows)->toHaveCount(1)
            ->and($aging->rows[0]->counterparty?->getAttribute('label'))->toBe('customer B');
    });

    it('buckets by days', function (int $days, AgingBucket $bucket): void {
        expect(AgingBucket::forAge($days))->toBe($bucket);
    })->with([[0, AgingBucket::UpTo30], [30, AgingBucket::UpTo30], [31, AgingBucket::From31To60], [60, AgingBucket::From31To60], [61, AgingBucket::From61To90], [90, AgingBucket::From61To90], [91, AgingBucket::Over90]]);
});
