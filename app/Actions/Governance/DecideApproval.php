<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Governance\ApprovalNotPending;
use App\Exceptions\Governance\SelfApprovalNotAllowed;
use App\Http\Portals\PortalContext;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The checker step: a different person with the type's approve permission approves (and the
 * change is applied in the same transaction) or rejects a pending, unexpired request (the
 * handler's reject hook runs in the same transaction).
 */
class DecideApproval
{
    use AsAction;

    public function handle(User $actor, ApprovalRequest $request, ApprovalDecision $decision, ?string $note = null): ApprovalRequest
    {
        Gate::forUser($actor)->authorize('decide', $request);

        if ($actor->id === $request->requested_by_id) {
            throw new SelfApprovalNotAllowed;
        }

        return DB::transaction(function () use ($actor, $request, $decision, $note): ApprovalRequest {
            $locked = ApprovalRequest::query()->lockForUpdate()->findOrFail($request->id);

            if (! $locked->isPending() || $locked->hasExpired(now())) {
                throw new ApprovalNotPending;
            }

            $locked->fill([
                'status' => $decision === ApprovalDecision::Approve ? ApprovalStatus::Approved : ApprovalStatus::Rejected,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);
            $locked->decidedBy()->associate($actor)->save();

            $handler = $locked->type->handler();
            $decision === ApprovalDecision::Approve ? $handler->apply($locked, $actor) : $handler->onRejected($locked, $actor);

            RecordAuditEntry::run(new AuditRecord(
                event: $decision === ApprovalDecision::Approve ? AuditEvent::ApprovalApproved : AuditEvent::ApprovalRejected,
                actor: $actor,
                organization: $actor->organization,
                subject: $locked,
                reason: $note,
                before: ['status' => ApprovalStatus::Pending->value],
                after: ['status' => $locked->status->value],
            ));

            return $locked;
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::enum(ApprovalDecision::class)],
            'note' => ['nullable', 'required_if:decision,reject', 'string', 'max:500'],
        ];
    }

    public function asController(ActionRequest $request, ApprovalRequest $approval): RedirectResponse
    {
        $actor = PortalContext::staff($request);

        $decided = $this->handle(
            $actor,
            $approval,
            ApprovalDecision::from($request->string('decision')->toString()),
            $request->filled('note') ? $request->string('note')->toString() : null,
        );

        return back()->with('status', "approval_{$decided->status->value}");
    }
}
