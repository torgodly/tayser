<?php

declare(strict_types=1);

use App\Actions\Governance\DecideApproval;
use App\Actions\Governance\EmergencyStopCash;
use App\Actions\Governance\RequestApproval;
use App\Data\Governance\CashSwitchChange;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Identity\TayserRole;
use App\Models\AuditEntry;
use App\Settings\PlatformSettings;
use Illuminate\Auth\Access\AuthorizationException;

describe('handle', function (): void {
    it('switches cash off at once, audits the reason and cancels pending cash proposals', function (): void {
        $manager = staffMember(TayserRole::GeneralManager);
        $operations = staffMember(TayserRole::Operations, $manager->organization);
        $opened = RequestApproval::run($operations, new CashSwitchChange(CashPurchaseMode::All), 'Open');
        DecideApproval::run($manager, $opened, ApprovalDecision::Approve);
        $reopen = RequestApproval::run($operations, new CashSwitchChange(CashPurchaseMode::SelectedMerchants), 'Narrow');

        EmergencyStopCash::run($manager, 'Fraud wave on cash orders');

        $entry = AuditEntry::query()->where('event', AuditEvent::CashEmergencyStopped->value)->sole();
        expect(app(PlatformSettings::class)->cash_purchase_mode)->toBe(CashPurchaseMode::Off)
            ->and($reopen->refresh()->status)->toBe(ApprovalStatus::Cancelled)
            ->and($entry->properties['reason'])->toBe('Fraud wave on cash orders')
            ->and($entry->properties['before'])->toBe(['mode' => 'all'])
            ->and($entry->properties['after'])->toBe(['mode' => 'off', 'cancelled_requests' => 1])
            ->and($entry->causer?->is($manager))->toBeTrue();

        $cancellation = AuditEntry::query()->where('event', AuditEvent::ApprovalCancelled->value)->sole();
        expect($cancellation->subject?->is($reopen))->toBeTrue()
            ->and($cancellation->properties['reason'])->toBe('Fraud wave on cash orders');
    });

    it('needs the emergency-stop permission', function (): void {
        expect(fn () => EmergencyStopCash::run(staffMember(TayserRole::Operations), 'No'))->toThrow(AuthorizationException::class);
    });
});
