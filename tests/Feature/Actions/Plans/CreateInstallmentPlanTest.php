<?php

declare(strict_types=1);

use App\Actions\Plans\CreateInstallmentPlan;
use App\Contracts\Customers\CommittedObligations;
use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Customers\CapacityHoldStatus;
use App\Enums\Governance\AuditEvent;
use App\Models\AuditEntry;
use App\Models\CapacityHold;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Order;
use App\States\Plans\InstallmentPlanStatus\Active;
use App\States\Plans\InstallmentStatus\Scheduled;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Collections;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->bank = Collections::bank();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->customer = Collections::customer($this->bank);
});

it('creates the plan at delivery from the order snapshot, first installment on the next deduction day (R3.5, §8.4)', function (): void {
    $this->travelTo(Collections::at('2026-10-10 12:00'));

    $plan = Collections::plan($this->customer, $this->branch, $this->phone);
    $installments = $plan->installments()->orderBy('sequence')->get();

    expect($plan->status)->toBeInstanceOf(Active::class)
        ->and($plan->months)->toBe(12)
        ->and($plan->monthly_amount)->toBe(375_000)
        ->and($plan->total_amount)->toBe(4_500_000)
        ->and($plan->rate_bps)->toBe(2000)
        ->and($plan->bank_id)->toBe($this->bank->id)
        ->and($plan->starts_on->toDateString())->toBe('2026-10-25')
        ->and($plan->ends_on->toDateString())->toBe('2027-09-25')
        ->and($installments)->toHaveCount(12)
        ->and($installments->first()->reference)->toBe(Installment::referenceFor((string) $plan->order->reference, 1))
        ->and($installments->first()->status)->toBeInstanceOf(Scheduled::class)
        ->and($installments->pluck('due_month')->map->format('Y-m')->first())->toBe('2026-10')
        ->and($installments->last()->due_month->format('Y-m'))->toBe('2027-09')
        ->and($installments->sum('amount'))->toBe(4_500_000)
        ->and(AuditEntry::query()->where('event', AuditEvent::InstallmentPlanCreated->value)->count())->toBe(1);
});

it('starts next month when delivered on or after the deduction day', function (string $deliveredAt, string $firstMonth): void {
    $this->travelTo(Collections::at($deliveredAt));

    expect(Collections::plan($this->customer, $this->branch, $this->phone)->starts_on->toDateString())->toBe($firstMonth);
})->with([
    'the 24th, late evening in Tripoli' => ['2026-10-24 23:30', '2026-10-25'],
    'the 25th itself' => ['2026-10-25 08:00', '2026-11-25'],
    'after the 25th' => ['2026-10-27 10:00', '2026-11-25'],
    'in December, across the year' => ['2026-12-26 10:00', '2027-01-25'],
]);

it('swaps the order holds for the plan in one step, so capacity is counted exactly once', function (): void {
    $capacity = app(CustomerCapacity::class);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $before = $capacity->available($this->customer)->dirham();

    $order = Collections::deliver($this->customer, $this->branch, $this->phone);

    expect($before)->toBe(792_000)
        ->and(CapacityHold::query()->where('status', CapacityHoldStatus::Held)->count())->toBe(0)
        ->and(app(CommittedObligations::class)->monthlyTotal($this->customer)->dirham())->toBe(375_000)
        ->and($capacity->available($this->customer->refresh())->dirham())->toBe(417_000)
        ->and($order->installmentPlan()->count())->toBe(1);
});

it('copies a schedule whose last installment absorbs the remainder (ADR 0002 §5)', function (): void {
    $order = Order::factory()->delivered()->for($this->customer)->create([
        'plan_months' => 3, 'total_amount' => 100_000, 'monthly_amount' => 33_330, 'schedule' => [33_330, 33_330, 33_340],
    ]);

    $plan = CreateInstallmentPlan::run($order);

    expect($plan?->installments()->orderBy('sequence')->pluck('amount')->all())->toBe([33_330, 33_330, 33_340])
        ->and($plan?->total_amount)->toBe(100_000)
        ->and(app(CommittedObligations::class)->monthlyTotal($this->customer)->dirham())->toBe(33_340);
});

it('is idempotent, makes no plan for cash or undelivered orders, and catches up missed deliveries', function (): void {
    $order = Order::factory()->delivered()->for($this->customer)->create();
    $cash = Order::factory()->cash()->delivered()->for($this->customer)->create();

    $this->artisan('plans:create-missing')->assertSuccessful();
    CreateInstallmentPlan::run($order);

    expect(InstallmentPlan::query()->count())->toBe(1)
        ->and(Installment::query()->count())->toBe(12)
        ->and(CreateInstallmentPlan::run($cash))->toBeNull()
        ->and(fn () => CreateInstallmentPlan::run(Order::factory()->ready()->for($this->customer)->create()))->toThrow(LogicException::class);
});
