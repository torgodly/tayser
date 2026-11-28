<?php

declare(strict_types=1);

namespace App\Support\Activation;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\ActivationRequest;
use App\Models\User;

/**
 * Writes an activation step to the bank's audit log (B2: every accept, reject, document request
 * and reopen is a «قرار»), with the status before and after. Customer and scheduler steps have no
 * staff actor and are recorded as anonymous.
 */
final class ActivationAudit
{
    /**
     * @param  array<string, mixed>  $after
     */
    public static function record(AuditEvent $event, ?User $actor, ActivationRequest $request, string $fromStatus, ?string $reason = null, array $after = []): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: $event,
            actor: $actor,
            organization: $request->bank,
            subject: $request,
            reason: $reason,
            before: ['status' => $fromStatus],
            after: ['status' => $request->status->getValue(), ...$after],
        ));
    }
}
