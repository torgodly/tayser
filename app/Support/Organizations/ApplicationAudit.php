<?php

declare(strict_types=1);

namespace App\Support\Organizations;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\MerchantApplication;
use App\Models\TayserOrganization;
use App\Models\User;

/**
 * Writes an application step to Tayser's audit log with the status before and after; steps the
 * public applicant takes have no staff actor and are recorded as anonymous.
 */
final class ApplicationAudit
{
    /**
     * @param  array<string, mixed>  $after
     */
    public static function record(AuditEvent $event, ?User $actor, MerchantApplication $application, string $fromStatus, ?string $reason = null, array $after = []): void
    {
        $organization = $actor?->organization instanceof TayserOrganization ? $actor->organization : TayserOrganization::query()->first();

        RecordAuditEntry::run(new AuditRecord(
            event: $event,
            actor: $actor,
            organization: $organization,
            subject: $application,
            reason: $reason,
            before: ['status' => $fromStatus],
            after: ['status' => $application->status->getValue(), ...$after],
        ));
    }
}
