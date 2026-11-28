<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Governance\AuditEvent;
use App\Models\Bundle;
use App\Models\User;

/**
 * Moves a bundle to a new status and audits it; a null actor is the system (auto-stop and
 * auto-resume on stock changes).
 */
final class BundleLifecycle
{
    public static function transition(Bundle $bundle, BundleStatus $to, ?User $actor, ?string $reason = null): void
    {
        $from = $bundle->status;

        $bundle->forceFill([
            'status' => $to,
            'auto_stopped_at' => $to === BundleStatus::AutoStopped ? now() : null,
        ]);

        if ($actor !== null) {
            $bundle->lastEditedBy()->associate($actor);
        }

        $bundle->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::BundleStatusChanged,
            actor: $actor,
            organization: $bundle->merchant,
            subject: $bundle,
            reason: $reason,
            before: ['status' => $from->value],
            after: ['status' => $to->value],
        ));
    }
}
