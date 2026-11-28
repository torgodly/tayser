<?php

declare(strict_types=1);

use App\Contracts\Customers\CommittedObligations;
use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Customers\CapacityHoldStatus;
use App\Enums\Customers\CustomerRefusalReason;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\ActivationRequest;
use App\Models\Customer;
use App\Support\Money\Lyd;

beforeEach(function (): void {
    $this->capacity = app(CustomerCapacity::class);
    // Salary 2,400.00 × 33% − a 380.00 car loan = 412.00 (ADR 0002 worked example).
    $this->customer = Customer::factory()->active(salaryAmount: 2_400_000, existingDeductionsAmount: 380_000)->create();
});

function capacityRefusal(CustomerRefusalReason $reason): Closure
{
    return fn (CustomerActionRefused $refused) => expect($refused->reason)->toBe($reason);
}

it('starts from the bank-granted monthly limit', function (): void {
    expect($this->capacity->available($this->customer)->equals(Lyd::of('412')))->toBeTrue();
});

it('accepts an order of 375.00 + 30.00 = 405.00 and then has 7.00 left (ADR 0002)', function (): void {
    $first = ActivationRequest::factory()->create();
    $second = ActivationRequest::factory()->create();

    $this->capacity->hold($this->customer, $first, Lyd::of('375'));
    $hold = $this->capacity->hold($this->customer, $second, Lyd::of('30'));

    expect($hold->status)->toBe(CapacityHoldStatus::Held)
        ->and($hold->holder?->is($second))->toBeTrue()
        ->and($this->capacity->available($this->customer)->equals(Lyd::of('7')))->toBeTrue();
});

it('refuses a hold above what is available with over_limit (docs/domain.md §8.1)', function (): void {
    $this->capacity->hold($this->customer, ActivationRequest::factory()->create(), Lyd::of('400'));

    expect(fn () => $this->capacity->hold($this->customer, ActivationRequest::factory()->create(), Lyd::of('12.01')))
        ->toThrow(fn (CustomerActionRefused $refused) => expect($refused->code())->toBe('over_limit'))
        ->and($this->customer->capacityHolds()->count())->toBe(1);
});

it('holds once per holder and releases idempotently, giving the capacity back', function (): void {
    $order = ActivationRequest::factory()->create();
    $hold = $this->capacity->hold($this->customer, $order, Lyd::of('300'));

    expect($this->capacity->hold($this->customer, $order, Lyd::of('300'))->is($hold))->toBeTrue();

    $this->capacity->release($order);
    $this->capacity->release($order);
    $this->capacity->release(ActivationRequest::factory()->create());

    expect($hold->refresh()->status)->toBe(CapacityHoldStatus::Released)
        ->and($hold->released_at)->not->toBeNull()
        ->and($this->capacity->available($this->customer)->equals(Lyd::of('412')))->toBeTrue()
        ->and(fn () => $this->capacity->hold($this->customer, $order, Lyd::of('300')))->toThrow(capacityRefusal(CustomerRefusalReason::HolderAlreadyReleased));
});

it('subtracts what active plans already commit, through the Plans contract', function (): void {
    app()->instance(CommittedObligations::class, new class implements CommittedObligations
    {
        public function monthlyTotal(Customer $customer): Lyd
        {
            return Lyd::of('375');
        }
    });
    $capacity = app(CustomerCapacity::class);

    expect($capacity->available($this->customer)->equals(Lyd::of('37')))->toBeTrue()
        ->and(fn () => $capacity->hold($this->customer, ActivationRequest::factory()->create(), Lyd::of('40')))->toThrow(capacityRefusal(CustomerRefusalReason::OverLimit));
});

it('never goes below zero', function (): void {
    $this->customer->forceFill(['available_amount' => 0])->save();

    expect($this->capacity->available($this->customer)->isZero())->toBeTrue();
});

it('gives nothing to customers who may not buy', function (Closure $customer, CustomerRefusalReason $reason): void {
    $blocked = $customer();

    expect($this->capacity->available($blocked)->isZero())->toBeTrue()
        ->and(fn () => $this->capacity->hold($blocked, ActivationRequest::factory()->create(), Lyd::of('10')))->toThrow(capacityRefusal($reason));
})->with([
    'suspended' => [fn () => Customer::factory()->suspended()->create(), CustomerRefusalReason::NotActive],
    'frozen' => [fn () => Customer::factory()->frozen()->create(), CustomerRefusalReason::NotActive],
    'pending activation' => [fn () => Customer::factory()->pendingActivation()->create(), CustomerRefusalReason::NotActive],
    'flagged after 3 failures' => [fn () => Customer::factory()->active()->create(['purchase_blocked_reason' => 'three_failures']), CustomerRefusalReason::PurchaseBlocked],
]);

it('refuses a non-positive hold', function (): void {
    expect(fn () => $this->capacity->hold($this->customer, ActivationRequest::factory()->create(), Lyd::zero()))->toThrow(InvalidArgumentException::class);
});
