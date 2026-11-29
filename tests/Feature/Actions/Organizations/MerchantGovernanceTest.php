<?php

declare(strict_types=1);

use App\Actions\Governance\DecideApproval;
use App\Actions\Organizations\ProposeMerchantRateChange;
use App\Actions\Organizations\ProposeMerchantReinstatement;
use App\Actions\Organizations\ProposeMerchantSuspension;
use App\Actions\Organizations\ShowMerchant;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Organizations\MerchantStatus;
use App\Events\Organizations\MerchantSuspended;
use App\Exceptions\Governance\ProposalChangesNothing;
use App\Exceptions\Governance\SelfApprovalNotAllowed;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\AuditEntry;
use App\Models\Merchant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    $this->merchant = Merchant::factory()->create(['rate_bps' => 2000]);
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->operations = staffMember(TayserRole::Operations);
    $this->manager = staffMember(TayserRole::GeneralManager);
});

it('keeps the current rate until the general manager approves, then applies it to new orders (A3-04)', function (): void {
    $approval = ProposeMerchantRateChange::run($this->operations, $this->merchant, 1800, 'عرض تنافسي');

    expect($approval->current_values)->toBe(['rate_bps' => 2000])
        ->and($this->merchant->refresh()->rate_bps)->toBe(2000);

    DecideApproval::run($this->manager, $approval, ApprovalDecision::Approve);

    expect($this->merchant->refresh()->rate_bps)->toBe(1800)
        ->and(sms()->lastMessageTo($this->owner->phone->formatE164()))->toContain('18%')
        ->and(AuditEntry::query()->where('event', AuditEvent::MerchantRateChanged->value)->sole()->properties['before'])->toBe(['rate_bps' => 2000]);
});

it('refuses a rate change that changes nothing, invalid rates and self-approval', function (): void {
    expect(fn () => ProposeMerchantRateChange::run($this->operations, $this->merchant, 2000, 'Same'))->toThrow(ProposalChangesNothing::class)
        ->and(fn () => ProposeMerchantRateChange::run($this->operations, $this->merchant, 0, 'Zero'))->toThrow(InvalidArgumentException::class);

    $approval = ProposeMerchantRateChange::run($this->manager, $this->merchant, 2200, 'GM proposes');

    expect(fn () => DecideApproval::run($this->manager, $approval, ApprovalDecision::Approve))->toThrow(SelfApprovalNotAllowed::class);
});

it('lets operations propose and only the general manager approve; merchants and banks never reach it', function (): void {
    expect(fn () => ProposeMerchantRateChange::run(staffMember(TayserRole::Finance), $this->merchant, 1800, 'Finance'))->toThrow(AuthorizationException::class)
        ->and(fn () => ProposeMerchantRateChange::run($this->owner, $this->merchant, 1800, 'Owner'))->toThrow(AuthorizationException::class)
        ->and(fn () => ProposeMerchantSuspension::run(staffMember(BankRole::Manager), $this->merchant, 'سبب الإيقاف', 'Bank'))->toThrow(AuthorizationException::class);

    $approval = ProposeMerchantRateChange::run($this->operations, $this->merchant, 1800, 'Lower');

    expect(fn () => DecideApproval::run(staffMember(TayserRole::Operations), $approval, ApprovalDecision::Approve))->toThrow(AuthorizationException::class)
        ->and(fn () => DecideApproval::run($this->owner, $approval, ApprovalDecision::Approve))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('suspends a store after the second approval with a reason the merchant sees; products leave the app (A3-05)', function (): void {
    Event::fake([MerchantSuspended::class]);
    $approval = ProposeMerchantSuspension::run($this->operations, $this->merchant, 'حصة متأخرة 30 يوماً', 'Unpaid invoices');

    expect($this->merchant->refresh()->status)->toBe(MerchantStatus::Active);

    DecideApproval::run($this->manager, $approval, ApprovalDecision::Approve);

    expect($this->merchant->refresh()->status)->toBe(MerchantStatus::Suspended)
        ->and($this->merchant->suspension_reason)->toBe('حصة متأخرة 30 يوماً')
        ->and($this->merchant->suspended_at)->not->toBeNull()
        ->and(sms()->lastMessageTo($this->owner->phone->formatE164()))->toContain('حصة متأخرة 30 يوماً')
        ->and($this->owner->notifications()->count())->toBe(1);
    Event::assertDispatched(MerchantSuspended::class, fn (MerchantSuspended $event) => $event->merchant->is($this->merchant));
});

it('reinstates a suspended store through the same second approval', function (): void {
    $suspended = Merchant::factory()->suspended()->create();

    expect(fn () => ProposeMerchantReinstatement::run($this->operations, $this->merchant, 'Not suspended'))->toThrow(OnboardingRefused::class, 'merchant_not_suspended')
        ->and(fn () => ProposeMerchantSuspension::run($this->operations, $suspended, 'سبب الإيقاف', 'Again'))->toThrow(OnboardingRefused::class, 'merchant_not_active')
        ->and(fn () => ProposeMerchantSuspension::run($this->operations, $this->merchant, '', 'No reason'))->toThrow(InvalidArgumentException::class);

    DecideApproval::run($this->manager, ProposeMerchantReinstatement::run($this->operations, $suspended, 'Paid'), ApprovalDecision::Approve);

    expect($suspended->refresh()->status)->toBe(MerchantStatus::Active)->and($suspended->suspension_reason)->toBeNull();
});

it('shows pending rate and suspension proposals on the merchant drawer (A-3.2)', function (): void {
    $approval = ProposeMerchantRateChange::run($this->operations, $this->merchant, 1800, 'Lower');

    $details = ShowMerchant::run($this->operations, $this->merchant);

    expect($details->pendingApprovals->sole()->is($approval))->toBeTrue()
        ->and($details->merchant->users->sole()->is($this->owner))->toBeTrue()
        ->and(fn () => ShowMerchant::run(staffMember(BankRole::Manager), $this->merchant))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));

    DecideApproval::run($this->manager, $approval, ApprovalDecision::Reject, 'Not now');

    expect($approval->refresh()->status)->toBe(ApprovalStatus::Rejected)
        ->and($this->merchant->refresh()->rate_bps)->toBe(2000)
        ->and(ShowMerchant::run($this->operations, $this->merchant)->pendingApprovals)->toBeEmpty();
});
