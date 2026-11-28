<?php

declare(strict_types=1);

use App\Actions\Governance\CancelApproval;
use App\Actions\Governance\ExpireApprovals;
use App\Actions\Governance\RequestApproval;
use App\Data\Governance\CashSwitchChange;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Governance\ApprovalNotPending;
use App\Models\ApprovalRequest;
use App\Models\AuditEntry;
use Illuminate\Auth\Access\AuthorizationException;

describe('CancelApproval', function (): void {
    it('lets the requester withdraw a pending request', function (): void {
        $operations = staffMember(TayserRole::Operations);
        $request = RequestApproval::run($operations, new CashSwitchChange(CashPurchaseMode::All), 'Try');

        expect(CancelApproval::run($operations, $request, 'Changed my mind')->status)->toBe(ApprovalStatus::Cancelled)
            ->and(AuditEntry::query()->where('event', AuditEvent::ApprovalCancelled->value)->exists())->toBeTrue()
            ->and(fn () => CancelApproval::run($operations, $request))->toThrow(ApprovalNotPending::class);
    });

    it('lets nobody else withdraw it', function (): void {
        $request = RequestApproval::run(staffMember(TayserRole::Operations), new CashSwitchChange(CashPurchaseMode::All), 'Try');

        expect(fn () => CancelApproval::run(staffMember(TayserRole::GeneralManager, $request->organization), $request))
            ->toThrow(AuthorizationException::class);
    });
});

describe('ExpireApprovals', function (): void {
    it('expires overdue pending requests once, audits them, and frees the slot for a new one', function (): void {
        $operations = staffMember(TayserRole::Operations);
        $old = RequestApproval::run($operations, new CashSwitchChange(CashPurchaseMode::All), 'Old');
        ApprovalRequest::factory()->approved()->expired()->create();

        $this->travel(7 * 24 * 60 + 1)->minutes();

        expect(ExpireApprovals::run())->toBe(1)
            ->and(ExpireApprovals::run())->toBe(0)
            ->and($old->refresh()->status)->toBe(ApprovalStatus::Expired)
            ->and(AuditEntry::query()->where('event', AuditEvent::ApprovalExpired->value)->count())->toBe(1)
            ->and(RequestApproval::run($operations, new CashSwitchChange(CashPurchaseMode::All), 'New')->isPending())->toBeTrue();
    });

    it('runs as the scheduled command', function (): void {
        $this->artisan('governance:expire-approvals')->expectsOutputToContain('Expired 0')->assertSuccessful();
    });
});
