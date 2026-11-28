<?php

declare(strict_types=1);

use App\Data\Ledger\Events\CashCollectionEvent;
use App\Data\Ledger\Events\InstallmentEvent;
use App\Data\Ledger\Events\InvoiceEvent;
use App\Data\Ledger\Events\MerchantPaymentEvent;
use App\Data\Ledger\Events\MerchantTransferEvent;
use App\Data\Ledger\Events\SaleEvent;
use App\Data\Ledger\JournalEntryData;
use App\Data\Ledger\JournalLineData;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Ledger\SaleType;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\ShareAccrual;
use App\Models\TayserOrganization;
use App\Support\Ledger\LedgerPostings;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * @return list<array{string, int, int}> account code, debit and credit in dirham
 */
function postedLines(JournalEntryData $entry): array
{
    return array_map(fn (JournalLineData $line): array => [$line->account->value, $line->debit->dirham(), $line->credit->dirham()], $entry->lines);
}

beforeEach(function (): void {
    $this->merchant = Merchant::factory()->make(['id' => 11]);
    $this->bank = Bank::factory()->make(['id' => 12]);
    $this->tayser = TayserOrganization::factory()->make(['id' => 13]);
    $this->source = Branch::factory()->make(['id' => 14, 'merchant_id' => 11]);
    $this->customer = Branch::factory()->make(['id' => 15, 'merchant_id' => 11]); // A stand-in customer.
    $this->at = CarbonImmutable::parse('2026-11-25 08:00', 'UTC');
    $this->installment = fn (bool $recovers = false): InstallmentEvent => new InstallmentEvent(
        $this->merchant, $this->bank, $this->source, Lyd::of('375.00'), $this->at, $this->customer, '2026-11', $recovers,
    );
    DB::enableQueryLog();
});

afterEach(function (): void {
    // Pure functions: building the postings never touches the database.
    expect(DB::getQueryLog())->toBe([]);
});

it('books an installment sale of 4,500.00 as unearned until delivery, then as installment revenue', function (): void {
    $sale = new SaleEvent($this->merchant, $this->source, SaleType::Installment, Lyd::of('4,500.00'), $this->at, $this->customer);
    [$placed] = LedgerPostings::sale($sale);
    [$delivered] = LedgerPostings::delivery($sale);

    expect($placed->book)->toBe($this->merchant)
        ->and($placed->event)->toBe(LedgerEventType::Sale)
        ->and(postedLines($placed))->toBe([['1111', 4_500_000, 0], ['2111', 0, 4_500_000]])
        ->and($placed->lines[0]->counterparty)->toBe($this->customer)
        ->and(postedLines($delivered))->toBe([['2111', 4_500_000, 0], ['4111', 0, 4_500_000]]);
});

it('books a delivered 3,960.00 cash sale as cash revenue', function (): void {
    [$delivered] = LedgerPostings::delivery(new SaleEvent($this->merchant, $this->source, SaleType::Cash, Lyd::of('3,960.00'), $this->at));

    expect(postedLines($delivered))->toBe([['2111', 3_960_000, 0], ['4112', 0, 3_960_000]]);
});

it('moves a deducted 375.00 installment from the customer to the bank, and into the bank\'s clearing', function (): void {
    [$merchantEntry, $bankEntry] = LedgerPostings::installmentDeducted(($this->installment)());

    expect($merchantEntry->book)->toBe($this->merchant)
        ->and(postedLines($merchantEntry))->toBe([['1113', 375_000, 0], ['1111', 0, 375_000]])
        ->and($merchantEntry->idempotencyKey)->toBe('2026-11')
        ->and($bankEntry->book)->toBe($this->bank)
        ->and(postedLines($bankEntry))->toBe([['2201', 375_000, 0], ['2202', 0, 375_000]])
        ->and($bankEntry->lines[1]->counterparty)->toBe($this->merchant);
});

it('settles the overdue receivable and clears the bank\'s arrears when a failed installment is finally deducted', function (): void {
    [$merchantEntry, $bankEntry] = LedgerPostings::installmentDeducted(($this->installment)(true));

    expect(postedLines($merchantEntry))->toBe([['1113', 375_000, 0], ['1112', 0, 375_000]])
        ->and(postedLines($bankEntry))->toBe([['2201', 375_000, 0], ['2202', 0, 375_000], ['2291', 375_000, 0], ['1291', 0, 375_000]]);
});

it('marks a failed installment overdue for the merchant and in arrears for the bank, moving no money', function (): void {
    [$merchantEntry, $bankEntry] = LedgerPostings::deductionFailed(($this->installment)());

    expect($merchantEntry->event)->toBe(LedgerEventType::DeductionFailed)
        ->and(postedLines($merchantEntry))->toBe([['1112', 375_000, 0], ['1111', 0, 375_000]])
        ->and(postedLines($bankEntry))->toBe([['1291', 375_000, 0], ['2291', 0, 375_000]]);
});

it('transfers the full deducted total to the merchant in one movement per book', function (): void {
    [$merchantEntry, $bankEntry] = LedgerPostings::transferToMerchant(
        new MerchantTransferEvent($this->bank, $this->merchant, $this->source, Lyd::of('46,800.00'), $this->at),
    );

    expect(postedLines($merchantEntry))->toBe([['1102', 46_800_000, 0], ['1113', 0, 46_800_000]])
        ->and(postedLines($bankEntry))->toBe([['2202', 46_800_000, 0], ['2203', 0, 46_800_000]]);
});

it('accrues the 62.50 share of a 375.00 installment, leaving the merchant 312.50 net (ADR 0002)', function (): void {
    $accrual = ShareAccrual::factory()->make(['merchant_id' => 11, 'source_id' => 14, 'sale_type' => SaleType::Installment, 'share_amount' => 62_500, 'accrued_at' => $this->at]);
    [$merchantEntry, $tayserEntry] = LedgerPostings::shareAccrued($accrual, $this->merchant, $this->tayser);
    [$deducted] = LedgerPostings::installmentDeducted(($this->installment)());

    $net = $deducted->lines[0]->debit->minus($merchantEntry->lines[0]->debit);

    expect(postedLines($merchantEntry))->toBe([['5111', 62_500, 0], ['2112', 0, 62_500]])
        ->and(postedLines($tayserEntry))->toBe([['1311', 62_500, 0], ['4311', 0, 62_500]])
        ->and($tayserEntry->lines[0]->counterparty)->toBe($this->merchant)
        ->and($net->format())->toBe('312.50 د.ل');
});

it('accrues a cash sale share as cash share revenue', function (): void {
    $accrual = ShareAccrual::factory()->cash()->make(['merchant_id' => 11, 'source_id' => 14, 'accrued_at' => $this->at]);
    [, $tayserEntry] = LedgerPostings::shareAccrued($accrual, $this->merchant, $this->tayser);

    expect(postedLines($tayserEntry))->toBe([['1311', 360_000, 0], ['4312', 0, 360_000]]);
});

it('invoices the November example (9,600.00) with no rounding line', function (): void {
    [$merchantEntry, $tayserEntry] = LedgerPostings::invoiceIssued(
        new InvoiceEvent($this->merchant, $this->tayser, $this->source, Lyd::of('9,600.00'), Lyd::of('9,600.00'), $this->at),
    );

    expect(postedLines($merchantEntry))->toBe([['2112', 9_600_000, 0], ['2113', 0, 9_600_000]])
        ->and(postedLines($tayserEntry))->toBe([['1312', 9_600_000, 0], ['1311', 0, 9_600_000]]);
});

it('sends an invoice\'s rounding residue to each book\'s rounding account', function (string $accrued, string $invoiced, array $merchantLines, array $tayserLines): void {
    [$merchantEntry, $tayserEntry] = LedgerPostings::invoiceIssued(
        new InvoiceEvent($this->merchant, $this->tayser, $this->source, Lyd::of($accrued), Lyd::of($invoiced), $this->at),
    );

    expect(postedLines($merchantEntry))->toBe($merchantLines)
        ->and(postedLines($tayserEntry))->toBe($tayserLines)
        ->and($merchantEntry->isBalanced())->toBeTrue()
        ->and($tayserEntry->isBalanced())->toBeTrue();
})->with([
    'rounded up' => ['7787.505', '7787.51', [['2112', 7_787_505, 0], ['5119', 5, 0], ['2113', 0, 7_787_510]], [['1312', 7_787_510, 0], ['4319', 0, 5], ['1311', 0, 7_787_505]]],
    'rounded down' => ['7787.504', '7787.50', [['2112', 7_787_504, 0], ['5119', 0, 4], ['2113', 0, 7_787_500]], [['1312', 7_787_500, 0], ['4319', 4, 0], ['1311', 0, 7_787_504]]],
]);

it('records the November 6,000.00 payment against the payable and the receivable', function (bool $inCash, string $fundsAccount): void {
    [$merchantEntry, $tayserEntry] = LedgerPostings::merchantPaymentRecorded(
        new MerchantPaymentEvent($this->merchant, $this->tayser, $this->source, Lyd::of('6,000.00'), $this->at, $inCash),
    );

    expect(postedLines($merchantEntry))->toBe([['2113', 6_000_000, 0], [$fundsAccount, 0, 6_000_000]])
        ->and(postedLines($tayserEntry))->toBe([['1301', 6_000_000, 0], ['1312', 0, 6_000_000]]);
})->with([
    'by transfer' => [false, '1102'],
    'in cash' => [true, '1101'],
]);

it('puts collected cash with the driver, or straight in the branch till for a pickup', function (): void {
    $driver = Branch::factory()->make(['id' => 16, 'merchant_id' => 11]); // A stand-in driver.
    [$withDriver] = LedgerPostings::cashCollected(new CashCollectionEvent($this->merchant, $this->source, Lyd::of('3,960.00'), Lyd::of('3,960.00'), $this->at, $driver));
    [$atBranch] = LedgerPostings::cashCollected(new CashCollectionEvent($this->merchant, $this->source, Lyd::of('3,960.00'), Lyd::of('3,960.00'), $this->at));

    expect(postedLines($withDriver))->toBe([['1114', 3_960_000, 0], ['1111', 0, 3_960_000]])
        ->and($withDriver->lines[0]->counterparty)->toBe($driver)
        ->and(postedLines($atBranch))->toBe([['1101', 3_960_000, 0], ['1111', 0, 3_960_000]]);
});

it('shows the difference when a driver hands over less, more or exactly the expected cash', function (string $received, array $lines): void {
    $driver = Branch::factory()->make(['id' => 16, 'merchant_id' => 11]); // A stand-in driver.
    [$handover] = LedgerPostings::cashHandedToBranch(new CashCollectionEvent($this->merchant, $this->source, Lyd::of('3,960.00'), Lyd::of($received), $this->at, $driver));

    expect(postedLines($handover))->toBe($lines)->and($handover->isBalanced())->toBeTrue();
})->with([
    'short' => ['3,900.00', [['1101', 3_900_000, 0], ['5112', 60_000, 0], ['1114', 0, 3_960_000]]],
    'over' => ['4,000.00', [['1101', 4_000_000, 0], ['5112', 0, 40_000], ['1114', 0, 3_960_000]]],
    'exact' => ['3,960.00', [['1101', 3_960_000, 0], ['1114', 0, 3_960_000]]],
]);

it('refuses a handover of cash no driver held', function (): void {
    LedgerPostings::cashHandedToBranch(new CashCollectionEvent($this->merchant, $this->source, Lyd::of('10.00'), Lyd::of('10.00'), $this->at));
})->throws(InvalidArgumentException::class);
