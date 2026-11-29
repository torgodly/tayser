<?php

declare(strict_types=1);

use App\Actions\Billing\IssueTayserInvoice;
use App\Actions\Billing\IssueTayserInvoices;
use App\Actions\Billing\RecordMerchantPayment;
use App\Actions\TayserShare\BuildMerchantShareStatement;
use App\Actions\TayserShare\ReverseShareAccrual;
use App\Enums\Ledger\LedgerAccountCode;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Ledger\SaleType;
use App\Models\AutoDebitMandate;
use App\Models\JournalEntry;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\States\Billing\Issued;
use App\States\Billing\Paid;
use App\States\Billing\Upcoming;
use Tests\Support\Billing;

beforeEach(function (): void {
    $this->billing = Billing::riyada();
});

it('issues the November invoice on 1 December: 7,800.00 + 1,800.00 = 9,600.00 (rules.md §5)', function (): void {
    $this->billing->november();

    $invoice = $this->billing->issue();

    expect($invoice->reference)->toBe('INV-TS-2026-11-0001')
        ->and($invoice->status)->toBeInstanceOf(Issued::class)
        ->and($invoice->installment_base_amount)->toBe(46_800_000)
        ->and($invoice->installment_share_amount)->toBe(7_800_000)
        ->and($invoice->cash_base_amount)->toBe(19_800_000)
        ->and($invoice->cash_share_amount)->toBe(1_800_000)
        ->and($invoice->total()->format())->toBe('9,600.00 د.ل')
        ->and($invoice->rate_bps)->toBe(2000)
        ->and($invoice->issued_on->toDateString())->toBe('2026-12-01')
        ->and($invoice->due_on->toDateString())->toBe('2026-12-07')
        ->and($invoice->accruals()->count())->toBe(8)
        ->and(sms()->lastMessageTo($this->billing->owner->phone->formatE164()))->toContain('INV-TS-2026-11-0001');
});

it('posts «invoice issued» in both books, moving the accruals from unbilled to invoiced', function (): void {
    $this->billing->november();
    $invoice = $this->billing->issue();

    $entries = JournalEntry::query()->whereMorphedTo('source', $invoice)->where('event_type', LedgerEventType::InvoiceIssued)->with('lines.account')->get();
    $tayser = $entries->firstWhere('book_type', 'tayser');
    $line = fn (JournalEntry $entry, LedgerAccountCode $code) => $entry->lines->first(fn ($line): bool => $line->account->code === $code);

    expect($entries)->toHaveCount(2)
        ->and($line($tayser, LedgerAccountCode::ReceivableFromMerchants)->debit_amount)->toBe(9_600_000)
        ->and($line($tayser, LedgerAccountCode::UnbilledShareReceivable)->credit_amount)->toBe(9_600_000)
        ->and($line($tayser, LedgerAccountCode::TayserRounding))->toBeNull();
});

it('rounds each line once and posts the residue to the rounding accounts (ADR 0002 §6)', function (): void {
    foreach (['2026-11-10', '2026-11-11', '2026-11-12'] as $day) {
        $this->billing->accrue(SaleType::Installment, '100.00', "{$day} 10:00"); // 16.667 each, 50.001 in all
    }

    $invoice = $this->billing->issue();
    $tayser = JournalEntry::query()->whereMorphedTo('source', $invoice)->where('book_type', 'tayser')->with('lines.account')->sole();
    $rounding = $tayser->lines->first(fn ($line): bool => $line->account->code === LedgerAccountCode::TayserRounding);

    expect($invoice->accrued_amount)->toBe(50_001)
        ->and($invoice->total_amount)->toBe(50_000)
        ->and($rounding->debit_amount)->toBe(1)
        ->and($tayser->lines->sum('debit_amount'))->toBe($tayser->lines->sum('credit_amount'));
});

it('is idempotent: issuing again returns the same invoice and posts nothing new', function (): void {
    $this->billing->november();
    $first = $this->billing->issue();
    $again = IssueTayserInvoice::run($this->billing->merchant, Billing::at('2026-11-01'));

    expect($again->is($first))->toBeTrue()
        ->and(TayserInvoice::query()->count())->toBe(1)
        ->and(JournalEntry::query()->where('event_type', LedgerEventType::InvoiceIssued)->count())->toBe(2);
});

it('leaves reversed accruals out of the invoice', function (): void {
    $this->billing->november();
    $reversed = $this->billing->accrue(SaleType::Installment, '600.00', '2026-11-20 09:00');
    ReverseShareAccrual::run($reversed, 'التحويل أُرجع');

    expect($this->billing->issue()->total()->format())->toBe('9,600.00 د.ل');
});

it('issues nothing for a month with nothing to bill', function (): void {
    expect($this->billing->issue())->toBeNull()
        ->and(TayserInvoice::query()->count())->toBe(0);
});

it('refuses to invoice a month that is still running', function (): void {
    $this->travelTo(Billing::at('2026-11-29 12:00'));

    IssueTayserInvoice::run($this->billing->merchant, Billing::at('2026-11-01'));
})->throws(InvalidArgumentException::class);

it('bills a late accrual of an invoiced month on the next invoice, never twice', function (): void {
    $this->billing->november();
    $this->billing->issue();
    $this->billing->accrue(SaleType::Installment, '600.00', '2026-11-30 20:00'); // reached the books after issuing
    $this->billing->accrue(SaleType::Installment, '1,200.00', '2026-12-05 09:00');

    $december = $this->billing->issue('2026-12', '2027-01-01 00:20');

    expect($december->reference)->toBe('INV-TS-2026-12-0001')
        ->and($december->installment_base_amount)->toBe(1_800_000)
        ->and($december->total()->format())->toBe('300.00 د.ل');
});

it('numbers invoices per month across stores', function (): void {
    $this->billing->november();
    $other = Merchant::factory()->create();
    $this->billing->accrue(SaleType::Cash, '1,100.00', '2026-11-03 10:00', merchant: $other);
    $this->travelTo(Billing::at('2026-12-01 00:20'));

    IssueTayserInvoices::run();

    expect(TayserInvoice::query()->orderBy('sequence')->pluck('reference')->all())->toBe(['INV-TS-2026-11-0001', 'INV-TS-2026-11-0002']);
});

it('spends a credit the store already has on the new invoice', function (): void {
    $this->billing->accrue(SaleType::Installment, '6,000.00', '2026-10-10 10:00'); // October: 1,000.00
    $october = $this->billing->issue('2026-10', '2026-11-01 00:20');
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('1,500.00', $october, paidOn: '2026-11-01'));
    $this->billing->november();

    $november = $this->billing->issue();

    expect($october->refresh()->status)->toBeInstanceOf(Paid::class)
        ->and($november->paid()->format())->toBe('500.00 د.ل')
        ->and($november->remaining()->format())->toBe('9,100.00 د.ل');
});

it('schedules the auto-debit 5 days after issuing when the store has a mandate', function (): void {
    AutoDebitMandate::factory()->for($this->billing->merchant)->create();
    $this->billing->november();

    $invoice = $this->billing->issue();

    expect($invoice->auto_debit_on->toDateString())->toBe('2026-12-06')
        ->and(sms()->lastMessageTo($this->billing->owner->phone->formatE164()))->toContain('2026-12-06');
});

it('keeps the running month as an upcoming invoice and issues it after the month ends', function (): void {
    $this->billing->accrue(SaleType::Installment, '15,600.00', '2026-11-25 09:00');
    $this->travelTo(Billing::at('2026-11-29 00:20'));

    expect(IssueTayserInvoices::run())->toBe(['issued' => 0, 'upcoming' => 1]);
    $upcoming = TayserInvoice::query()->sole();
    $this->billing->accrue(SaleType::Installment, '15,600.00', '2026-11-29 09:00');
    IssueTayserInvoices::run();

    expect($upcoming->refresh()->status)->toBeInstanceOf(Upcoming::class)
        ->and($upcoming->total()->format())->toBe('5,200.00 د.ل')
        ->and(JournalEntry::query()->where('event_type', LedgerEventType::InvoiceIssued)->count())->toBe(0);

    $this->travelTo(Billing::at('2026-12-01 00:20'));
    expect(IssueTayserInvoices::run())->toBe(['issued' => 1, 'upcoming' => 0])
        ->and($upcoming->refresh()->status)->toBeInstanceOf(Issued::class)
        ->and($upcoming->reference)->toBe('INV-TS-2026-11-0001')
        ->and(IssueTayserInvoices::run())->toBe(['issued' => 0, 'upcoming' => 0]);
});

it('keeps the share statement equal to the invoice once issued (ShareCharges rebound)', function (): void {
    $this->billing->accrue(SaleType::Installment, '100.00', '2026-11-10 10:00');
    $this->billing->accrue(SaleType::Installment, '100.00', '2026-11-11 10:00');
    $invoice = $this->billing->issue();

    $statement = BuildMerchantShareStatement::run($this->billing->finance, $this->billing->merchant, Billing::at('2026-11-01'));

    expect($statement->due()->equals($invoice->total()))->toBeTrue()
        ->and($statement->due()->format())->toBe('33.33 د.ل');
});
