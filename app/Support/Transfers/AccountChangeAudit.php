<?php

declare(strict_types=1);

namespace App\Support\Transfers;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\AccountChangeRequest;
use App\Models\User;

/**
 * Writes an account-change step to the acting organization's audit log (the merchant's for the
 * owner's code, Tayser's or the bank's for their decisions), with the status before and after and
 * only the masked account.
 */
final class AccountChangeAudit
{
    /**
     * @param  array<string, mixed>  $after
     */
    public static function record(AuditEvent $event, ?User $actor, AccountChangeRequest $request, string $fromStatus, ?string $reason = null, array $after = []): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: $event,
            actor: $actor,
            organization: $actor === null ? $request->merchant : $actor->organization,
            subject: $request,
            reason: $reason,
            before: ['status' => $fromStatus],
            after: ['status' => $request->status->getValue(), 'account' => $request->account->maskedIban(), ...$after],
        ));
    }
}
