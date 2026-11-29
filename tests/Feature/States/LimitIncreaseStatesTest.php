<?php

declare(strict_types=1);

use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\Approved;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\AwaitingBankManager;
use App\States\LimitIncrease\AwaitingCustomer;
use App\States\LimitIncrease\CustomerRejected;
use App\States\LimitIncrease\Expired;
use App\States\LimitIncrease\LimitIncreaseStatus;
use App\States\LimitIncrease\PartiallyApproved;
use App\States\LimitIncrease\Rejected;
use App\States\LimitIncrease\Withdrawn;
use App\Support\LimitIncrease\LimitIncreaseMath;
use App\Support\Money\Lyd;
use Spatie\ModelStates\Exceptions\TransitionNotFound;

it('starts waiting for the customer', function (): void {
    expect(LimitIncreaseRequest::factory()->create()->status)->toBeInstanceOf(AwaitingCustomer::class);
});

it('allows exactly the documented transitions', function (string $from, array $allowed): void {
    $all = [AwaitingCustomer::class, CustomerRejected::class, AtBank::class, AwaitingBankManager::class, Approved::class, PartiallyApproved::class, Rejected::class, Expired::class, Withdrawn::class];
    $request = LimitIncreaseRequest::factory()->create(['status' => $from]);

    foreach ($all as $to) {
        expect($request->status->canTransitionTo($to))->toBe(in_array($to, $allowed, true), "{$from} → {$to}");
    }
})->with([
    'awaiting customer' => [AwaitingCustomer::class, [CustomerRejected::class, AtBank::class, Withdrawn::class, Expired::class]],
    'at bank' => [AtBank::class, [AwaitingBankManager::class, Approved::class, PartiallyApproved::class, Rejected::class, Expired::class, Withdrawn::class]], // withdrawn: the customer was suspended
    'awaiting manager' => [AwaitingBankManager::class, [AtBank::class, Approved::class, PartiallyApproved::class, Rejected::class, Expired::class, Withdrawn::class]],
    'approved' => [Approved::class, []],
    'partially approved' => [PartiallyApproved::class, []],
    'rejected' => [Rejected::class, []],
    'expired' => [Expired::class, []],
    'withdrawn' => [Withdrawn::class, []],
    'customer rejected' => [CustomerRejected::class, []],
]);

it('throws on an illegal transition', function (): void {
    $request = LimitIncreaseRequest::factory()->withdrawn()->create();

    expect(fn () => $request->status->transitionTo(AtBank::class))->toThrow(TransitionNotFound::class);
});

it('labels every status in Arabic and English', function (): void {
    foreach (LimitIncreaseStatus::getStateMapping() as $state) {
        $name = $state::$name;
        app()->setLocale('ar');
        $arabic = __("limit_increase.enums.limit_increase_status.{$name}");
        app()->setLocale('en');

        expect($arabic)->not->toStartWith('limit_increase.')
            ->and(__("limit_increase.enums.limit_increase_status.{$name}"))->not->toStartWith('limit_increase.');
    }
});

it('computes the ratio a raise needs, rounded up so the limit never falls short (B-4.1)', function (): void {
    $customer = Customer::factory()->active(salaryAmount: 3_000_000)->create();
    $withDeductions = Customer::factory()->active(salaryAmount: 2_400_000, existingDeductionsAmount: 380_000)->create();

    expect(LimitIncreaseMath::currentRatioBps($customer))->toBe(3300)
        ->and(LimitIncreaseMath::ratioAfterBps($customer, Lyd::of('750')))->toBe(5800)
        ->and(LimitIncreaseMath::ratioAfterBps($customer, Lyd::of('500')))->toBe(4967)
        ->and(LimitIncreaseMath::limitAt($customer, 4967)->dirham())->toBeGreaterThanOrEqual(1_490_000)
        ->and(LimitIncreaseMath::officerMaxIncrease($customer, 5000)->equals(Lyd::of('510')))->toBeTrue()
        ->and(LimitIncreaseMath::ratioAfterBps($withDeductions, Lyd::of('58')))->toBe(3542)
        ->and(LimitIncreaseMath::limitAt($withDeductions, 3542)->equals(Lyd::of('470.08')))->toBeTrue()
        ->and(LimitIncreaseMath::officerMaxIncrease($customer, 3000)->isZero())->toBeTrue();
});
