<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Governance\ApprovalAlreadyPending;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The maker step: records a proposed change for a second person to decide (ADR 0003 §1), in the
 * approver organization the type names. At most one request per type and subject can be pending
 * in an organization.
 */
class RequestApproval
{
    use AsAction;

    public function handle(User $actor, ApprovalPayload $payload, string $reason, ?Model $subject = null): ApprovalRequest
    {
        $type = $payload->type();
        Gate::forUser($actor)->authorize('create', [ApprovalRequest::class, $type, $subject, $payload]);

        $handler = $type->handler();
        $handler->validate($payload, $subject);

        try {
            return DB::transaction(function () use ($actor, $payload, $reason, $subject, $handler): ApprovalRequest {
                $request = new ApprovalRequest([
                    'type' => $payload->type(),
                    'payload' => $payload->toArray(),
                    'current_values' => $handler->currentValues($payload, $subject),
                    'reason' => $reason,
                    'status' => ApprovalStatus::Pending,
                    'expires_at' => now()->addHours($payload->type()->lifetimeHours()),
                ]);
                $request->organization()->associate($actor->organization);
                $request->approverOrganization()->associate($handler->approverOrganization($actor, $subject));
                $request->subject()->associate($subject);
                $request->requestedBy()->associate($actor)->save();

                RecordAuditEntry::run(new AuditRecord(
                    event: AuditEvent::ApprovalRequested,
                    actor: $actor,
                    organization: $actor->organization,
                    subject: $request,
                    reason: $reason,
                    before: $request->current_values,
                    after: $request->payload,
                ));

                return $request;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ApprovalAlreadyPending;
        }
    }
}
