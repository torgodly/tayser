<?php

declare(strict_types=1);

use App\Actions\Customers\HoldCustomerCapacity;
use App\Actions\Governance\DecideApproval;
use App\Actions\Plans\CreateInstallmentPlan;
use App\Actions\Risk\ProposeRiskFlagLift;
use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Customers\CustomerRefusalReason;
use App\Enums\Deductions\CollectionAlert;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Identity\TayserRole;
use App\Enums\Risk\RiskFlagStatus;
use App\Enums\Risk\RiskFlagType;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Exceptions\Deductions\CollectionRefused;
use App\Exceptions\Governance\SelfApprovalNotAllowed;
use App\Models\Installment;
use App\Models\Order;
use App\Models\RiskFlag;
use App\Models\TayserOrganization;
use App\Notifications\Deductions\CollectionNotification;
use App\States\Plans\InstallmentPlanStatus\Completed;
use App\Support\Deductions\ThreeFailuresFlag;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Collections;

beforeEach(function (): void {
    Notification::fake();
    $this->bank = Collections::bank();
    $this->customer = Collections::customer($this->bank);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $order = Order::factory()->delivered()->for($this->customer)->create([
        'plan_months' => 3, 'total_amount' => 1_500_000, 'monthly_amount' => 500_000, 'schedule' => [500_000, 500_000, 500_000],
    ]);
    $this->plan = CreateInstallmentPlan::run($order);
    $this->runMonth = function (string $month, bool $fail): void {
        foreach (['25', '28'] as $day) {
            if ($fail) {
                Installment::query()->whereBelongsTo($this->plan, 'plan')->whereDate('due_month', "{$month}-01")
                    ->each(fn (Installment $installment) => Collections::api()->failNext($installment->reference));
            }

            $this->travelTo(Collections::at("{$month}-{$day} 06:10"));
            $this->artisan('deductions:run-days');
        }
    };
});

it('completes the plan after its last installment and gives the capacity back (GS14-01)', function (): void {
    $capacity = app(CustomerCapacity::class);
    expect($capacity->available($this->customer)->dirham())->toBe(292_000);

    foreach (['2026-10', '2026-11', '2026-12'] as $month) {
        ($this->runMonth)($month, false);
    }

    expect($this->plan->refresh()->status)->toBeInstanceOf(Completed::class)
        ->and($this->plan->completed_at)->not->toBeNull()
        ->and($capacity->available($this->customer->refresh())->dirham())->toBe(792_000)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('خطتك اكتملت');
});

it('flags the customer after three cumulative failures and blocks installment purchases (R4.6, GS7-04)', function (): void {
    $risk = staffMember(TayserRole::RiskCompliance, TayserOrganization::current());
    ($this->runMonth)('2026-10', true);
    ($this->runMonth)('2026-11', false);
    ($this->runMonth)('2026-12', true);
    expect(RiskFlag::query()->count())->toBe(0);

    ($this->runMonth)('2027-01', true);

    $flag = RiskFlag::query()->sole();
    expect($flag->type)->toBe(RiskFlagType::ThreeFailures)
        ->and($flag->failure_count)->toBe(3)
        ->and($this->customer->refresh()->purchase_blocked_reason)->toBe('three_failures')
        ->and($this->customer->failure_flagged_at)->not->toBeNull()
        ->and(ThreeFailuresFlag::check($this->customer))->toBeNull()
        ->and(fn () => HoldCustomerCapacity::run($this->customer, Order::factory()->for($this->customer)->create(), Lyd::ofDirham(10_000)))
        ->toThrow(fn (CustomerActionRefused $refused) => expect($refused->reason)->toBe(CustomerRefusalReason::PurchaseBlocked));
    Notification::assertSentTo($risk, CollectionNotification::class, fn (CollectionNotification $n): bool => $n->alert === CollectionAlert::CustomerFlagged);
});

it('lifts a flag only through a second approval: operations ask, risk approves (GS7-04)', function (): void {
    $flag = RiskFlag::factory()->for($this->customer)->create();
    $this->customer->forceFill(['purchase_blocked_reason' => 'three_failures'])->save();
    $operations = staffMember(TayserRole::Operations, TayserOrganization::current());
    $risk = staffMember(TayserRole::RiskCompliance, TayserOrganization::current());

    $request = ProposeRiskFlagLift::run($operations, $flag, 'الزبون سدد في الفرع', 'RC-7781');

    expect($flag->displayStatus())->toBe(RiskFlagStatus::LiftRequested)
        ->and(fn () => ProposeRiskFlagLift::run($risk, $flag, 'reason'))->toThrow(AuthorizationException::class)
        ->and(fn () => DecideApproval::run($operations, $request, ApprovalDecision::Approve))->toThrow(AuthorizationException::class);

    DecideApproval::run($risk, $request, ApprovalDecision::Approve);

    expect($flag->refresh()->status)->toBe(RiskFlagStatus::Lifted)
        ->and($flag->lifted_by_id)->toBe($risk->id)
        ->and($this->customer->refresh()->purchase_blocked_reason)->toBeNull()
        ->and(ThreeFailuresFlag::failuresSinceLastLift($this->customer))->toBe(0)
        ->and(fn () => ProposeRiskFlagLift::run($operations, $flag, 'again'))->toThrow(CollectionRefused::class);
});

it('refuses the same person approving their own lift request', function (): void {
    $flag = RiskFlag::factory()->for($this->customer)->create();
    $manager = staffMember(TayserRole::GeneralManager, TayserOrganization::current());
    $request = ProposeRiskFlagLift::run($manager, $flag, 'سدد');

    expect(fn () => DecideApproval::run($manager, $request, ApprovalDecision::Approve))->toThrow(SelfApprovalNotAllowed::class);
});
