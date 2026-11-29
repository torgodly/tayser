<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Governance\ApprovalNotPending;
use App\Http\Portals\PortalContext;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The requester withdraws their own pending request; the type's handler undoes, in the same
 * transaction, whatever the proposal had put in motion (a limit increase goes back to the officer).
 */
class CancelApproval
{
    use AsAction;

    public function handle(User $actor, ApprovalRequest $request, ?string $note = null): ApprovalRequest
    {
        Gate::forUser($actor)->authorize('cancel', $request);

        return DB::transaction(function () use ($actor, $request, $note): ApprovalRequest {
            $locked = ApprovalRequest::query()->lockForUpdate()->findOrFail($request->id);

            if (! $locked->isPending()) {
                throw new ApprovalNotPending;
            }

            $locked->fill(['status' => ApprovalStatus::Cancelled, 'decided_at' => now(), 'decision_note' => $note]);
            $locked->decidedBy()->associate($actor)->save();
            $locked->type->handler()->onCancelled($locked, $actor);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ApprovalCancelled,
                actor: $actor,
                organization: $actor->organization,
                subject: $locked,
                reason: $note,
                before: ['status' => ApprovalStatus::Pending->value],
                after: ['status' => ApprovalStatus::Cancelled->value],
            ));

            return $locked;
        });
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['note' => ['nullable', 'string', 'max:500']];
    }

    public function asController(ActionRequest $request, ApprovalRequest $approval): RedirectResponse
    {
        $actor = PortalContext::staff($request);

        $this->handle($actor, $approval, $request->filled('note') ? $request->string('note')->toString() : null);

        return back()->with('status', 'approval_cancelled');
    }
}
