<?php

declare(strict_types=1);

namespace App\Support\Replacements;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\ReplacementRequest;
use App\Models\User;

/**
 * Audits a decision on a replacement request in the store's log (ADR 0003 §3): the status before and after, and why.
 */
final class ReplacementAudit
{
    /**
     * Needs the merchant loaded.
     *
     * @param  array<string, mixed>  $after
     */
    public static function record(AuditEvent $event, ?User $actor, ReplacementRequest $request, string $before, array $after = [], ?string $reason = null): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: $event,
            actor: $actor,
            organization: $request->merchant,
            subject: $request,
            reason: $reason,
            before: ['status' => $before],
            after: ['status' => $request->status->getValue(), ...$after],
        ));
    }
}
