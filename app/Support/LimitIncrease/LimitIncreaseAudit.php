<?php

declare(strict_types=1);

namespace App\Support\LimitIncrease;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\Bank;
use App\Models\LimitIncreaseRequest;
use App\Models\Merchant;
use App\Models\User;

/**
 * Writes a limit-increase step to an audit log with the status before and after: merchant and
 * customer steps to the merchant's log, bank decisions and deadlines to the bank's. Customer and
 * scheduler steps have no staff actor and are recorded as anonymous.
 */
final class LimitIncreaseAudit
{
    /**
     * @param  array<string, mixed>  $after
     */
    public static function record(AuditEvent $event, ?User $actor, LimitIncreaseRequest $request, Merchant|Bank $log, string $fromStatus, ?string $reason = null, array $after = []): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: $event,
            actor: $actor,
            organization: $log,
            subject: $request,
            reason: $reason,
            before: ['status' => $fromStatus],
            after: ['status' => $request->status->getValue(), ...$after],
        ));
    }
}
