<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\ApprovalType;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Http\Portals\PortalContext;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Settings\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Switches cash purchases off at once, with no second approval, and audits it with the reason
 * (ADR 0003 §2). Pending cash-switch proposals are cancelled so none can silently reopen cash;
 * reopening needs a fresh, approved proposal.
 */
class EmergencyStopCash
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    public function handle(User $actor, string $reason): void
    {
        Gate::forUser($actor)->authorize(AdminPermission::CashEmergencyStop->value);

        DB::transaction(function () use ($actor, $reason): void {
            $before = $this->settings->cash_purchase_mode;
            $this->settings->cash_purchase_mode = CashPurchaseMode::Off;
            $this->settings->save();

            $cancelled = $actor->organization->approvalRequests()
                ->pending()
                ->where('type', ApprovalType::CashSwitchChange)
                ->lockForUpdate()
                ->get()
                ->each(fn (ApprovalRequest $request) => $this->supersede($request, $actor, $reason))
                ->count();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::CashEmergencyStopped,
                actor: $actor,
                organization: $actor->organization,
                reason: $reason,
                before: ['mode' => $before->value],
                after: ['mode' => CashPurchaseMode::Off->value, 'cancelled_requests' => $cancelled],
            ));
        });
    }

    /**
     * Cancels one pending cash proposal and audits it, like a withdrawal by the stopper.
     */
    private function supersede(ApprovalRequest $request, User $actor, string $reason): void
    {
        $request->fill([
            'status' => ApprovalStatus::Cancelled,
            'decided_at' => now(),
            'decision_note' => 'Superseded by the emergency cash stop.',
        ]);
        $request->decidedBy()->associate($actor)->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::ApprovalCancelled,
            actor: $actor,
            organization: $actor->organization,
            subject: $request,
            reason: $reason,
            before: ['status' => ApprovalStatus::Pending->value],
            after: ['status' => ApprovalStatus::Cancelled->value],
        ));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:500']];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        $actor = PortalContext::staff($request);

        $this->handle($actor, $request->string('reason')->toString());

        return back()->with('status', 'cash_stopped');
    }
}
