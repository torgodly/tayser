<?php

declare(strict_types=1);

use App\Actions\Customers\SuspendCustomer;
use App\Actions\LimitIncrease\CancelLimitIncreasesOfSuspendedCustomer;
use App\Actions\LimitIncrease\RecommendLimitIncrease;
use App\Enums\Customers\CustomerSuspensionReason;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Identity\BankRole;
use App\States\LimitIncrease\Approved;
use App\States\LimitIncrease\Withdrawn;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\Notification;
use Tests\Support\LimitIncreaseScenario;

beforeEach(function (): void {
    Notification::fake();
    $this->s = new LimitIncreaseScenario;
    $this->suspend = fn (CustomerSuspensionReason $reason = CustomerSuspensionReason::AccountHold) => SuspendCustomer::run(
        staffMember(BankRole::ActivationOfficer, $this->s->bank), $this->s->customer, $reason,
    );
});

it('withdraws a request still waiting for the customer when the customer is suspended', function (): void {
    $request = $this->s->requested('300');

    ($this->suspend)();

    expect($request->refresh()->status)->toBeInstanceOf(Withdrawn::class)
        ->and($request->closed_at)->not->toBeNull()
        ->and($request->next_allowed_at)->toBeNull(); // no 30-day block
});

it('withdraws a request at the bank and cancels the recommendation waiting for the manager', function (): void {
    $request = $this->s->atBank('750');
    $approval = RecommendLimitIncrease::run($this->s->officer, $request, Lyd::of('750'), 'راتب ثابت');

    ($this->suspend)();

    expect($request->refresh()->status)->toBeInstanceOf(Withdrawn::class)
        ->and($request->next_allowed_at)->toBeNull()
        ->and($approval->refresh()->status)->toBe(ApprovalStatus::Cancelled);
});

it('leaves closed requests alone and is idempotent', function (): void {
    $request = $this->s->atBank('300');
    $request->forceFill(['status' => Approved::class, 'closed_at' => now()])->save();

    ($this->suspend)(CustomerSuspensionReason::CustomerRequest);

    expect($request->refresh()->status)->toBeInstanceOf(Approved::class)
        ->and(CancelLimitIncreasesOfSuspendedCustomer::run($this->s->customer))->toBe(0);
});
