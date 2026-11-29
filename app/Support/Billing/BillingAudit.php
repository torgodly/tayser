<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes the audit entry of a share-billing step: the actor's organization, or none for the
 * scheduler (an anonymous cause).
 */
final class BillingAudit
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public static function record(AuditEvent $event, ?User $actor, Model $subject, array $before = [], array $after = [], ?string $reason = null): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: $event,
            actor: $actor,
            organization: $actor?->organization,
            subject: $subject,
            reason: $reason,
            before: $before,
            after: $after,
        ));
    }
}
