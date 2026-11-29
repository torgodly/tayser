<?php

declare(strict_types=1);

use App\Actions\Billing\ListMerchantInvoices;
use App\Actions\Billing\ListMerchantPayments;
use App\Actions\Billing\RecordMerchantPayment;
use App\Actions\Billing\ShowTayserInvoice;
use App\Actions\Billing\SummarizeMerchantDues;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\SaleType;
use App\Models\AutoDebitMandate;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\TayserInvoice;
use Illuminate\Support\Facades\DB;
use Tests\Support\Billing;

beforeEach(function (): void {
    $this->billing = Billing::riyada();
});

it('shows no dues for a store with nothing collected (MW-7.0 «لا مستحق»)', function (): void {
    $this->travelTo(Billing::at('2026-11-29 10:00'));
    $summary = SummarizeMerchantDues::run($this->billing->owner, $this->billing->merchant);

    expect($summary->hasNoDues())->toBeTrue()
        ->and($summary->overdueInvoices)->toBe(0)
        ->and(ListMerchantInvoices::run($this->billing->owner, $this->billing->merchant)->total())->toBe(0)
        ->and(ListMerchantPayments::run($this->billing->owner, $this->billing->merchant)->total())->toBe(0);
});

it('summarises the November example: due 9,600.00, paid 6,000.00, remaining 3,600.00', function (): void {
    $this->billing->november();
    $invoice = $this->billing->issue();
    $this->travelTo(Billing::at('2026-12-03 10:00'));
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('6,000.00', $invoice));
    $this->billing->accrue(SaleType::Installment, '1,200.00', '2026-12-02 09:00');
    AutoDebitMandate::factory()->for($this->billing->merchant)->create();

    $summary = SummarizeMerchantDues::run($this->billing->owner, $this->billing->merchant);

    expect($summary->due->format())->toBe('9,600.00 د.ل')
        ->and($summary->paid->format())->toBe('6,000.00 د.ل')
        ->and($summary->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($summary->overdue->isZero())->toBeTrue()
        ->and($summary->upcoming->format())->toBe('200.00 د.ل')
        ->and($summary->upcomingIssuedOn->toDateString())->toBe('2027-01-01')
        ->and($summary->paidThisYear->format())->toBe('6,000.00 د.ل')
        ->and($summary->autoDebitActive)->toBeTrue();
});

it('counts the overdue part and the invoices paid this year', function (): void {
    $this->travelTo(Billing::at('2026-12-20 10:00'));
    TayserInvoice::factory()->forMonth('2026-10')->amount(1_240_000)->overdue()->for($this->billing->merchant)->create();
    TayserInvoice::factory()->forMonth('2026-09')->paid()->for($this->billing->merchant)->create(['paid_at' => now()]);

    $summary = SummarizeMerchantDues::run($this->billing->finance, $this->billing->merchant);

    expect($summary->overdue->format())->toBe('1,240.00 د.ل')
        ->and($summary->overdueInvoices)->toBe(1)
        ->and($summary->invoicesPaidThisYear)->toBe(1);
});

it('lists invoices newest first and shows one with its payments', function (): void {
    $this->billing->accrue(SaleType::Installment, '6,000.00', '2026-10-10 10:00');
    $october = $this->billing->issue('2026-10', '2026-11-01 00:20');
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('1,000.00', $october, paidOn: '2026-11-01'));
    $this->billing->november();
    $this->billing->issue();

    $page = ListMerchantInvoices::run($this->billing->owner, $this->billing->merchant);
    $shown = ShowTayserInvoice::run($this->billing->owner, $october);

    expect(collect($page->items())->pluck('reference')->all())->toBe(['INV-TS-2026-11-0001', 'INV-TS-2026-10-0001'])
        ->and($shown->allocations)->toHaveCount(1)
        ->and($shown->allocations->first()->payment->reference)->toBe('JMH-TR-55812');
});

it('lists payments with their invoices in a fixed number of queries', function (): void {
    $touch = fn () => collect(ListMerchantPayments::run($this->billing->owner, $this->billing->merchant)->items())
        ->each(fn (MerchantPayment $payment) => [$payment->invoice?->reference, $payment->hasReceipt()]);
    $invoice = TayserInvoice::factory()->for($this->billing->merchant)->create();
    MerchantPayment::factory()->count(2)->for($this->billing->merchant)->create(['tayser_invoice_id' => $invoice->id]);
    $touch();
    DB::enableQueryLog();
    $touch();
    $baseline = count(DB::getQueryLog());
    MerchantPayment::factory()->count(5)->for($this->billing->merchant)->create(['tayser_invoice_id' => TayserInvoice::factory()->forMonth('2026-10')->for($this->billing->merchant)->create()->id]);
    DB::flushQueryLog();
    $touch();

    expect(count(DB::getQueryLog()))->toBe($baseline);
});

it('keeps each store to its own dues', function (Closure $actor, int $status): void {
    $invoice = TayserInvoice::factory()->for($this->billing->merchant)->create();

    expect(fn () => SummarizeMerchantDues::run($actor->call($this), $this->billing->merchant))->toThrow(Billing::denied($status))
        ->and(fn () => ListMerchantInvoices::run($actor->call($this), $this->billing->merchant))->toThrow(Billing::denied($status))
        ->and(fn () => ListMerchantPayments::run($actor->call($this), $this->billing->merchant))->toThrow(Billing::denied($status))
        ->and(fn () => ShowTayserInvoice::run($actor->call($this), $invoice))->toThrow(Billing::denied($status));
})->with([
    'a seller of the store' => [fn () => staffMember(MerchantRole::Seller, $this->billing->merchant), 403],
    'another store\'s owner' => [fn () => staffMember(MerchantRole::Owner, Merchant::factory()->create()), 404],
    'a bank manager' => [fn () => staffMember(BankRole::Manager), 404],
]);
