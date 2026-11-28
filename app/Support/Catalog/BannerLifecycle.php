<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\BannerStatus;
use App\Enums\Governance\AuditEvent;
use App\Models\Banner;
use App\Models\User;

/**
 * Moves a banner to a new editorial status and audits it.
 */
final class BannerLifecycle
{
    public static function transition(Banner $banner, BannerStatus $to, User $actor, ?string $reason = null): void
    {
        $from = $banner->status;

        $banner->fill(['status' => $to, 'published_at' => $to === BannerStatus::Published ? now() : $banner->published_at]);
        $banner->lastEditedBy()->associate($actor)->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::BannerStatusChanged,
            actor: $actor,
            organization: $actor->organization,
            subject: $banner,
            reason: $reason,
            before: ['status' => $from->value],
            after: ['status' => $to->value],
        ));
    }
}
