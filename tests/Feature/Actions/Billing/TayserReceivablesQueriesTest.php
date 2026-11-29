<?php

declare(strict_types=1);

use App\Actions\Billing\ListPaymentVerificationQueue;
use App\Actions\Billing\ListShareReceivables;
use App\Actions\Billing\ListUnappliedPayments;
use App\Actions\Billing\SummarizeMonthlyShareRevenue;
use App\Actions\Billing\SummarizeShareMonth;
use App\Data\Billing\ReceivableRow;
use App\Data\Billing\UnappliedPaymentRow;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\AgingBucket;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\TayserInvoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\Billing;

beforeEach(function (): void {
    $this->billing = Billing::riyada();
    $this->finance = $this->billing->finance;
    $this->travelTo(Billing::at('2026-12-20 10:00'));
});

it('lists stores with open invoices, the most overdue first, aged by days past due (R8.4)', function (): void {
    $baraka = Merchant::factory()->create(['trade_name' => 'البركة للأجهزة']);
    TayserInvoice::factory()->forMonth('2026-10')->amount(1_240_000)->overdue()->for($baraka)->create(); // due 7 Nov, 43 days late
    TayserInvoice::factory()->forMonth('2026-11')->amount(500_000)->for($baraka)->create(); // due 7 Dec, 13 days late
    TayserInvoice::factory()->for($this->billing->merchant)->create(['paid_amount' => 6_000_000, 'due_on' => '2026-12-27']);
    TayserInvoice::factory()->forMonth('2026-10')->paid()->for(Merchant::factory())->create();

    $rows = ListShareReceivables::run($this->finance)->items();
    [$first, $second] = $rows;

    expect($rows)->toHaveCount(2)
        ->and($first)->toBeInstanceOf(ReceivableRow::class)
        ->and($first->merchant->is($baraka))->toBeTrue()
        ->and($first->inBucket(AgingBucket::From31To60)->format())->toBe('1,240.00 د.ل')
        ->and($first->inBucket(AgingBucket::UpTo30)->format())->toBe('500.00 د.ل')
        ->and($first->daysOverdue)->toBe(43)
        ->and($first->oldest->reference)->toStartWith('INV-TS-2026-10')
        ->and($second->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($second->notYetDue->format())->toBe('3,600.00 د.ل')
        ->and($second->overdue()->isZero())->toBeTrue();
});

it('loads a page of receivables in a fixed number of queries', function (): void {
    $touch = fn () => collect(ListShareReceivables::run($this->finance)->items())->each(fn (ReceivableRow $row) => $row->merchant->trade_name);
    TayserInvoice::factory()->count(2)->sequence(fn ($s) => ['period_start' => '2026-0'.($s->index + 7).'-01'])->for($this->billing->merchant)->create();
    $touch();
    DB::enableQueryLog();
    $touch();
    $baseline = count(DB::getQueryLog());
    Merchant::factory()->count(4)->create()->each(fn (Merchant $merchant) => TayserInvoice::factory()->for($merchant)->create());
    DB::flushQueryLog();
    $touch();

    expect(count(DB::getQueryLog()))->toBe($baseline);
});

it('summarises a month across stores (A-7.0 KPIs)', function (): void {
    TayserInvoice::factory()->for($this->billing->merchant)->create(['paid_amount' => 6_000_000]);
    TayserInvoice::factory()->paid()->for(Merchant::factory())->create();
    TayserInvoice::factory()->overdue()->for(Merchant::factory())->create();
    TayserInvoice::factory()->forMonth('2026-10')->for(Merchant::factory())->create();

    $summary = SummarizeShareMonth::run($this->finance, Billing::at('2026-11-15'));

    expect($summary->share->format())->toBe('28,800.00 د.ل')
        ->and($summary->merchants)->toBe(3)
        ->and($summary->paid->format())->toBe('15,600.00 د.ل')
        ->and($summary->paidMerchants)->toBe(1)
        ->and($summary->openMerchants)->toBe(2)
        ->and($summary->remaining()->format())->toBe('13,200.00 د.ل')
        ->and($summary->overdueInvoices)->toBe(1);
});

it('queues reported payments by answer date', function (): void {
    $late = MerchantPayment::factory()->overdueForVerification()->for($this->billing->merchant)->create();
    $soon = MerchantPayment::factory()->for($this->billing->merchant)->create();
    MerchantPayment::factory()->unapplied()->for($this->billing->merchant)->create();

    $queue = ListPaymentVerificationQueue::run($this->finance);

    expect(collect($queue->items())->pluck('id')->all())->toBe([$late->id, $soon->id]);
});

it('suggests the open invoice that matches an unapplied payment (A-7.2)', function (): void {
    $october = TayserInvoice::factory()->forMonth('2026-10')->amount(2_000_000)->overdue()->for($this->billing->merchant)->create();
    TayserInvoice::factory()->amount(1_860_000)->for($this->billing->merchant)->create();
    $exact = MerchantPayment::factory()->unapplied()->for($this->billing->merchant)->create(['amount' => 2_000_000]);
    $odd = MerchantPayment::factory()->unapplied()->for($this->billing->merchant)->create(['amount' => 750_000, 'paid_on' => now()->addDay()->toDateString()]);

    [$first, $second] = ListUnappliedPayments::run($this->finance)->items();

    expect($first)->toBeInstanceOf(UnappliedPaymentRow::class)
        ->and($first->payment->is($exact))->toBeTrue()
        ->and($first->suggested->is($october))->toBeTrue()
        ->and($first->openInvoices)->toHaveCount(2)
        ->and($second->payment->is($odd))->toBeTrue()
        ->and($second->suggested->is($october))->toBeTrue();
});

it('reads the monthly share revenue from the invoices', function (): void {
    TayserInvoice::factory()->for($this->billing->merchant)->create(['paid_amount' => 6_000_000]);
    TayserInvoice::factory()->forMonth('2026-10')->amount(2_000_000)->for($this->billing->merchant)->create();
    TayserInvoice::factory()->forMonth('2026-12')->amount(300_000)->upcoming()->for($this->billing->merchant)->create();
    TayserInvoice::factory()->forMonth('2025-12')->for($this->billing->merchant)->create();

    $months = SummarizeMonthlyShareRevenue::run($this->finance, 2026);

    expect(array_map(fn ($month): string => $month->month->format('Y-m'), $months))->toBe(['2026-10', '2026-11', '2026-12'])
        ->and($months[1]->installmentShare->format())->toBe('7,800.00 د.ل')
        ->and($months[1]->cashShare->format())->toBe('1,800.00 د.ل')
        ->and($months[1]->total()->format())->toBe('9,600.00 د.ل')
        ->and($months[1]->collected->format())->toBe('6,000.00 د.ل')
        ->and($months[2]->isProjection)->toBeTrue()
        ->and($months[1]->isProjection)->toBeFalse();
});

it('shows empty queues', function (): void {
    expect(ListShareReceivables::run($this->finance)->total())->toBe(0)
        ->and(ListPaymentVerificationQueue::run($this->finance)->total())->toBe(0)
        ->and(ListUnappliedPayments::run($this->finance)->total())->toBe(0)
        ->and(SummarizeMonthlyShareRevenue::run($this->finance, 2026))->toBe([])
        ->and(SummarizeShareMonth::run($this->finance, Billing::at('2026-11-15'))->share->isZero())->toBeTrue();
});

it('keeps the receivables to Tayser finance', function (Closure $actor, int $status): void {
    expect(fn () => ListShareReceivables::run($actor->call($this)))->toThrow(Billing::denied($status))
        ->and(fn () => ListPaymentVerificationQueue::run($actor->call($this)))->toThrow(Billing::denied($status))
        ->and(fn () => ListUnappliedPayments::run($actor->call($this)))->toThrow(Billing::denied($status))
        ->and(fn () => SummarizeShareMonth::run($actor->call($this), now()))->toThrow(Billing::denied($status))
        ->and(fn () => SummarizeMonthlyShareRevenue::run($actor->call($this), 2026))->toThrow(Billing::denied($status));
})->with([
    'Tayser operations' => [fn () => staffMember(TayserRole::Operations, $this->billing->tayser), 403],
    'a store owner' => [fn () => $this->billing->owner, 404],
    'a suspended finance user' => [fn () => User::factory()->withRole(TayserRole::Finance, $this->billing->tayser)->suspended()->create(), 403],
]);

it('lets the general manager read them too', function (): void {
    expect(ListShareReceivables::run($this->billing->manager)->total())->toBe(0);
});

it('keeps the owner out of the queues even with a store id', function (): void {
    expect(fn () => ListUnappliedPayments::run(staffMember(MerchantRole::Owner)))->toThrow(Billing::denied(404));
});
