<?php

declare(strict_types=1);

use App\Actions\Governance\RequestApproval;
use App\Data\Governance\CashSwitchChange;
use App\Data\Governance\DunningDurationsChange;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\ApprovalType;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Governance\ApprovalAlreadyPending;
use App\Exceptions\Governance\ProposalChangesNothing;
use App\Models\AuditEntry;
use App\Settings\PlatformSettings;
use Illuminate\Auth\Access\AuthorizationException;

describe('handle', function (): void {
    it('records a pending request with the proposal, the current values and the reason', function (): void {
        $this->freezeSecond();
        $operations = staffMember(TayserRole::Operations);

        $request = RequestApproval::run($operations, new CashSwitchChange(CashPurchaseMode::All), 'Holiday season');

        expect($request->status)->toBe(ApprovalStatus::Pending)
            ->and($request->type)->toBe(ApprovalType::CashSwitchChange)
            ->and($request->payload)->toBe(['mode' => 'all'])
            ->and($request->current_values)->toBe(['mode' => 'off'])
            ->and($request->requested_by_id)->toBe($operations->id)
            ->and($request->organization->is($operations->organization))->toBeTrue()
            ->and($request->expires_at->equalTo(now()->addDays(7)))->toBeTrue()
            ->and($request->approverOrganization->is($operations->organization))->toBeTrue()
            ->and(app(PlatformSettings::class)->cash_purchase_mode)->toBe(CashPurchaseMode::Off);

        $entry = AuditEntry::query()->where('event', AuditEvent::ApprovalRequested->value)->sole();
        expect($entry->properties['before'])->toBe(['mode' => 'off'])
            ->and($entry->properties['after'])->toBe(['mode' => 'all'])
            ->and($entry->properties['reason'])->toBe('Holiday season');
    });

    it('allows only one pending request per change', function (): void {
        $operations = staffMember(TayserRole::Operations);
        RequestApproval::run($operations, new CashSwitchChange(CashPurchaseMode::All), 'First');

        expect(fn () => RequestApproval::run($operations, new CashSwitchChange(CashPurchaseMode::SelectedMerchants), 'Second'))
            ->toThrow(ApprovalAlreadyPending::class);
    });

    it('refuses a proposal that changes nothing', function (): void {
        $finance = staffMember(TayserRole::Finance);

        expect(fn () => RequestApproval::run($finance, new DunningDurationsChange(7, 30), 'Same'))->toThrow(ProposalChangesNothing::class)
            ->and(RequestApproval::run($finance, new DunningDurationsChange(10, 45), 'Longer')->payload)->toBe(['reminder_days' => 10, 'suspend_days' => 45]);
    });

    it('needs the type\'s propose permission', function (TayserRole|BankRole $role, CashSwitchChange|DunningDurationsChange $change): void {
        expect(fn () => RequestApproval::run(staffMember($role), $change, 'Try'))->toThrow(AuthorizationException::class);
    })->with([
        'content proposing cash' => [TayserRole::Content, new CashSwitchChange(CashPurchaseMode::All)],
        'operations proposing dunning' => [TayserRole::Operations, new DunningDurationsChange(10, 45)],
        'a bank manager' => [BankRole::Manager, new CashSwitchChange(CashPurchaseMode::All)],
    ]);

    it('refuses impossible dunning durations', function (int $reminder, int $suspend): void {
        new DunningDurationsChange($reminder, $suspend);
    })->with([[0, 30], [30, 30], [40, 30], [7, 181]])->throws(InvalidArgumentException::class);
});
