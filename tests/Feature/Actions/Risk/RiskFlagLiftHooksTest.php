<?php

declare(strict_types=1);

use App\Actions\Governance\CancelApproval;
use App\Actions\Governance\DecideApproval;
use App\Actions\Governance\ExpireApprovals;
use App\Actions\Risk\ProposeRiskFlagLift;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Identity\TayserRole;
use App\Enums\Risk\RiskFlagStatus;
use App\Models\Customer;
use App\Models\RiskFlag;
use App\Models\TayserOrganization;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    Notification::fake();
    TayserOrganization::factory()->create();
    $this->customer = Customer::factory()->active()->create(['purchase_blocked_reason' => 'three_failures']);
    $this->flag = RiskFlag::factory()->for($this->customer)->create();
    $this->operations = staffMember(TayserRole::Operations, TayserOrganization::current());
    $this->risk = staffMember(TayserRole::RiskCompliance, TayserOrganization::current());
});

it('stores lift_requested while the lift approval waits, and the customer stays blocked', function (): void {
    ProposeRiskFlagLift::run($this->operations, $this->flag, 'سدد في الفرع', 'RC-7781');

    expect($this->flag->refresh()->status)->toBe(RiskFlagStatus::LiftRequested)
        ->and($this->flag->displayStatus())->toBe(RiskFlagStatus::LiftRequested)
        ->and(RiskFlag::query()->raised()->count())->toBe(1)
        ->and($this->customer->refresh()->purchase_blocked_reason)->toBe('three_failures');
});

it('returns the flag to active when risk rejects the lift, and a new request can be made', function (): void {
    $request = ProposeRiskFlagLift::run($this->operations, $this->flag, 'سدد');

    DecideApproval::run($this->risk, $request, ApprovalDecision::Reject, 'لا يوجد إيصال');

    expect($this->flag->refresh()->status)->toBe(RiskFlagStatus::Active)
        ->and($this->customer->refresh()->purchase_blocked_reason)->toBe('three_failures');

    ProposeRiskFlagLift::run($this->operations, $this->flag, 'سدد مع الإيصال', 'RC-7782');
    expect($this->flag->refresh()->status)->toBe(RiskFlagStatus::LiftRequested);
});

it('returns the flag to active when operations withdraw the request', function (): void {
    $request = ProposeRiskFlagLift::run($this->operations, $this->flag, 'سدد');

    CancelApproval::run($this->operations, $request);

    expect($this->flag->refresh()->status)->toBe(RiskFlagStatus::Active);
});

it('returns the flag to active when the request expires unanswered', function (): void {
    ProposeRiskFlagLift::run($this->operations, $this->flag, 'سدد');
    $this->travel(30)->days();

    expect(ExpireApprovals::run())->toBe(1)
        ->and($this->flag->refresh()->status)->toBe(RiskFlagStatus::Active);
});

it('lifts only a flag still waiting for its approval', function (): void {
    $request = ProposeRiskFlagLift::run($this->operations, $this->flag, 'سدد');
    DecideApproval::run($this->risk, $request, ApprovalDecision::Approve);

    expect($this->flag->refresh()->status)->toBe(RiskFlagStatus::Lifted)
        ->and($this->customer->refresh()->purchase_blocked_reason)->toBeNull();
});
