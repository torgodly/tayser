<?php

declare(strict_types=1);

use App\Actions\Governance\DecideApproval;
use App\Actions\Governance\RequestApproval;
use App\Data\Governance\CashSwitchChange;
use App\Data\Governance\DunningDurationsChange;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Governance\ApprovalNotPending;
use App\Exceptions\Governance\SelfApprovalNotAllowed;
use App\Models\ApprovalRequest;
use App\Models\AuditEntry;
use App\Models\TayserOrganization;
use App\Settings\PlatformSettings;
use Illuminate\Auth\Access\AuthorizationException;

function cashProposal(): ApprovalRequest
{
    return RequestApproval::run(staffMember(TayserRole::Operations), new CashSwitchChange(CashPurchaseMode::All), 'Holiday season');
}

describe('handle', function (): void {
    it('applies an approved cash switch in the same transaction and audits before and after', function (): void {
        $request = cashProposal();
        $manager = staffMember(TayserRole::GeneralManager, $request->organization);

        $decided = DecideApproval::run($manager, $request, ApprovalDecision::Approve, 'Go');

        expect($decided->status)->toBe(ApprovalStatus::Approved)
            ->and($decided->decided_by_id)->toBe($manager->id)
            ->and(app(PlatformSettings::class)->cash_purchase_mode)->toBe(CashPurchaseMode::All);

        $change = AuditEntry::query()->where('event', AuditEvent::CashPurchaseModeChanged->value)->sole();
        expect($change->properties['before'])->toBe(['mode' => 'off'])
            ->and($change->properties['after'])->toBe(['mode' => 'all'])
            ->and($change->properties['reason'])->toBe('Holiday season')
            ->and(AuditEntry::query()->where('event', AuditEvent::ApprovalApproved->value)->exists())->toBeTrue();
    });

    it('applies approved dunning durations', function (): void {
        $request = RequestApproval::run(staffMember(TayserRole::Finance), new DunningDurationsChange(10, 45), 'Give merchants more time');

        DecideApproval::run(staffMember(TayserRole::GeneralManager, $request->organization), $request, ApprovalDecision::Approve);

        $settings = app(PlatformSettings::class);
        expect($settings->dunning_reminder_days)->toBe(10)->and($settings->dunning_suspend_days)->toBe(45);
    });

    it('changes nothing on a rejection', function (): void {
        $request = cashProposal();

        $decided = DecideApproval::run(staffMember(TayserRole::GeneralManager, $request->organization), $request, ApprovalDecision::Reject, 'Not now');

        expect($decided->status)->toBe(ApprovalStatus::Rejected)
            ->and($decided->decision_note)->toBe('Not now')
            ->and(app(PlatformSettings::class)->cash_purchase_mode)->toBe(CashPurchaseMode::Off);
    });

    it('never lets the requester decide their own request, even with the approve permission', function (): void {
        $manager = staffMember(TayserRole::GeneralManager);
        $request = RequestApproval::run($manager, new CashSwitchChange(CashPurchaseMode::All), 'My idea');

        expect(fn () => DecideApproval::run($manager, $request, ApprovalDecision::Approve))->toThrow(SelfApprovalNotAllowed::class)
            ->and($request->refresh()->isPending())->toBeTrue();
    });

    it('needs the type\'s approve permission', function (): void {
        $request = cashProposal();

        expect(fn () => DecideApproval::run(staffMember(TayserRole::Operations, $request->organization), $request, ApprovalDecision::Approve))
            ->toThrow(AuthorizationException::class);
    });

    it('treats another organization\'s request as missing', function (): void {
        $request = cashProposal();
        $elsewhere = staffMember(TayserRole::GeneralManager, TayserOrganization::factory()->create());

        try {
            DecideApproval::run($elsewhere, $request, ApprovalDecision::Approve);
            $this->fail('Expected a denial.');
        } catch (AuthorizationException $denied) {
            expect($denied->status())->toBe(404);
        }
    });

    it('decides a request only once, and never after it expired', function (): void {
        $request = cashProposal();
        $manager = staffMember(TayserRole::GeneralManager, $request->organization);
        DecideApproval::run($manager, $request, ApprovalDecision::Reject, 'No');

        $late = cashProposal();
        $this->travel(8)->days();

        expect(fn () => DecideApproval::run($manager, $request, ApprovalDecision::Approve))->toThrow(ApprovalNotPending::class)
            ->and(fn () => DecideApproval::run($manager, $late, ApprovalDecision::Approve))->toThrow(ApprovalNotPending::class)
            ->and(app(PlatformSettings::class)->cash_purchase_mode)->toBe(CashPurchaseMode::Off);
    });
});
