<?php

declare(strict_types=1);

use App\Actions\Customers\AdjustCustomerCapacityHold;
use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Customers\CustomerRefusalReason;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\ActivationRequest;
use App\Models\Customer;
use App\Support\Money\Lyd;

beforeEach(function (): void {
    $this->capacity = app(CustomerCapacity::class);
    // 2,400.00 × 33% − 380.00 = 412.00 available.
    $this->customer = Customer::factory()->active(salaryAmount: 2_400_000, existingDeductionsAmount: 380_000)->create();
    $this->order = ActivationRequest::factory()->create();
});

it('refuses to replay a hold with a different amount instead of returning the old hold (QA L1)', function (): void {
    $hold = $this->capacity->hold($this->customer, $this->order, Lyd::of('300'));

    expect($this->capacity->hold($this->customer, $this->order, Lyd::of('300'))->is($hold))->toBeTrue()
        ->and(fn () => $this->capacity->hold($this->customer, $this->order, Lyd::of('250')))->toThrow(LogicException::class)
        ->and($hold->refresh()->monthly_amount)->toBe(300_000);
});

it('lowers a hold for a partly rejected order and gives the difference back (QA L1)', function (): void {
    $this->capacity->hold($this->customer, $this->order, Lyd::of('300'));

    $hold = $this->capacity->adjust($this->order, Lyd::of('120'));

    expect($hold->monthly_amount)->toBe(120_000)
        ->and($this->capacity->available($this->customer)->equals(Lyd::of('292')))->toBeTrue();
});

it('raises a hold only within what is still available (QA L1)', function (): void {
    $this->capacity->hold($this->customer, $this->order, Lyd::of('300'));

    expect(AdjustCustomerCapacityHold::run($this->order, Lyd::of('412'))->monthly_amount)->toBe(412_000)
        ->and(fn () => AdjustCustomerCapacityHold::run($this->order, Lyd::of('412.01')))
        ->toThrow(fn (CustomerActionRefused $refused) => expect($refused->reason)->toBe(CustomerRefusalReason::OverLimit));
});

it('refuses to adjust a released or missing hold, or to a non-positive amount (QA L1)', function (): void {
    expect(fn () => AdjustCustomerCapacityHold::run($this->order, Lyd::of('10')))
        ->toThrow(fn (CustomerActionRefused $refused) => expect($refused->reason)->toBe(CustomerRefusalReason::NoActiveHold));

    $this->capacity->hold($this->customer, $this->order, Lyd::of('300'));
    expect(fn () => AdjustCustomerCapacityHold::run($this->order, Lyd::zero()))->toThrow(InvalidArgumentException::class);

    $this->capacity->release($this->order);
    expect(fn () => AdjustCustomerCapacityHold::run($this->order, Lyd::of('10')))
        ->toThrow(fn (CustomerActionRefused $refused) => expect($refused->reason)->toBe(CustomerRefusalReason::NoActiveHold));
});
