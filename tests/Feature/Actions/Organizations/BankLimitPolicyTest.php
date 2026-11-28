<?php

declare(strict_types=1);

use App\Actions\Governance\DecideApproval;
use App\Actions\Organizations\ProposeBankLimitPolicy;
use App\Data\Organizations\BankLimitPolicyChange;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Organizations\BankLimitPolicy;
use App\Exceptions\Governance\ProposalChangesNothing;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\Customer;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create();
    $this->manager = staffMember(BankRole::Manager, $this->bank);
    $this->systemAdmin = staffMember(BankRole::SystemAdmin, $this->bank);
    $this->customer = Customer::factory()->active($this->bank, 2_400_000)->create();
});

function fixedRatio(int $baseBps, int $officerBps = 5000): BankLimitPolicyChange
{
    return new BankLimitPolicyChange(BankLimitPolicy::FixedRatio, $baseBps, $officerBps);
}

it('keeps the current policy until the system administrator approves the manager\'s proposal (B11-03)', function (): void {
    $approval = ProposeBankLimitPolicy::run($this->manager, $this->bank, fixedRatio(4000), 'رفع النسبة الأساسية إلى 40%');

    expect($approval->status)->toBe(ApprovalStatus::Pending)
        ->and($approval->approverOrganization->is($this->bank))->toBeTrue()
        ->and($approval->current_values)->toBe(['limit_policy' => 'fixed_ratio', 'base_ratio_bps' => 3300, 'officer_limit_ratio_bps' => 5000])
        ->and($this->bank->refresh()->base_ratio_bps)->toBe(3300)
        ->and($this->customer->refresh()->available_amount)->toBe(792_000);
});

it('applies after the second approval and recalculates customers: 2,400.00 × 40% = 960.00 (GS12-01)', function (): void {
    $suspended = Customer::factory()->suspended($this->bank)->create();
    $registered = Customer::factory()->create(['bank_id' => $this->bank->id]);
    $otherBank = Customer::factory()->active()->create();
    $approval = ProposeBankLimitPolicy::run($this->manager, $this->bank, fixedRatio(4000), 'Raise the base ratio');

    DecideApproval::run($this->systemAdmin, $approval, ApprovalDecision::Approve);

    expect($this->bank->refresh()->base_ratio_bps)->toBe(4000)
        ->and($this->customer->refresh()->available_amount)->toBe(960_000)
        ->and($suspended->refresh()->available_amount)->toBe(960_000)
        ->and($registered->refresh()->available_amount)->toBeNull()
        ->and($otherBank->refresh()->available_amount)->toBe(792_000)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('960.00')
        ->and(AuditEntry::query()->where('event', AuditEvent::BankLimitPolicyChanged->value)->sole()->properties['after']['base_ratio_bps'])->toBe(4000)
        ->and(AuditEntry::query()->where('event', AuditEvent::CustomerAvailableRecalculated->value)->count())->toBe(2);
});

it('switches to no limit: the whole salary minus the account\'s deductions', function (): void {
    $loaded = Customer::factory()->active($this->bank, 2_400_000, 380_000)->create();
    $approval = ProposeBankLimitPolicy::run($this->manager, $this->bank, new BankLimitPolicyChange(BankLimitPolicy::None, 3300, 5000), 'No cap');

    DecideApproval::run($this->systemAdmin, $approval, ApprovalDecision::Approve);

    expect($loaded->refresh()->available_amount)->toBe(2_020_000)
        ->and($this->customer->refresh()->available_amount)->toBe(2_400_000);
});

it('changes nothing when the proposal is rejected', function (): void {
    $approval = ProposeBankLimitPolicy::run($this->manager, $this->bank, fixedRatio(4000), 'Raise');

    DecideApproval::run($this->systemAdmin, $approval, ApprovalDecision::Reject, 'Not this quarter');

    expect($this->bank->refresh()->base_ratio_bps)->toBe(3300)
        ->and($this->customer->refresh()->available_amount)->toBe(792_000);
});

it('lets only the manager propose and only the bank\'s system administrator approve (B11-04)', function (): void {
    expect(fn () => ProposeBankLimitPolicy::run(staffMember(BankRole::ActivationOfficer, $this->bank), $this->bank, fixedRatio(4000), 'Officer'))->toThrow(AuthorizationException::class)
        ->and(fn () => ProposeBankLimitPolicy::run($this->systemAdmin, $this->bank, fixedRatio(4000), 'Admin'))->toThrow(AuthorizationException::class)
        ->and(fn () => ProposeBankLimitPolicy::run(staffMember(TayserRole::GeneralManager), $this->bank, fixedRatio(4000), 'Tayser'))->toThrow(AuthorizationException::class)
        ->and(fn () => ProposeBankLimitPolicy::run(staffMember(BankRole::Manager), $this->bank, fixedRatio(4000), 'Other bank'))->toThrow(AuthorizationException::class);

    $approval = ProposeBankLimitPolicy::run($this->manager, $this->bank, fixedRatio(4000), 'Raise');

    expect(fn () => DecideApproval::run($this->manager, $approval, ApprovalDecision::Approve))->toThrow(AuthorizationException::class)
        ->and(fn () => DecideApproval::run(staffMember(BankRole::Manager, $this->bank), $approval, ApprovalDecision::Approve))->toThrow(AuthorizationException::class)
        ->and(fn () => DecideApproval::run(staffMember(BankRole::SystemAdmin), $approval, ApprovalDecision::Approve))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => DecideApproval::run(staffMember(TayserRole::GeneralManager), $approval, ApprovalDecision::Approve))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('refuses a proposal that changes nothing and invalid ratios', function (): void {
    expect(fn () => ProposeBankLimitPolicy::run($this->manager, $this->bank, fixedRatio(3300), 'Same'))->toThrow(ProposalChangesNothing::class)
        ->and(fn () => fixedRatio(50))->toThrow(InvalidArgumentException::class)
        ->and(fn () => fixedRatio(4000, 3500))->toThrow(InvalidArgumentException::class)
        ->and(fn () => fixedRatio(4000, 10_001))->toThrow(InvalidArgumentException::class);
});
