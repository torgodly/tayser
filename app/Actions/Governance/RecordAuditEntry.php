<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Models\AuditEntry;
use LogicException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Appends one entry to the audit log. IP address and user agent are added centrally
 * (AppServiceProvider::configureAudit), so callers only state the business facts.
 */
class RecordAuditEntry
{
    use AsAction;

    public function handle(AuditRecord $record): AuditEntry
    {
        $logger = activity('audit')
            ->event($record->event->value)
            ->withProperties([
                'organization_type' => $record->organization?->getMorphClass(),
                'organization_id' => $record->organization?->getKey(),
                'reason' => $record->reason,
                'before' => $record->before,
                'after' => $record->after,
            ]);

        if ($record->actor !== null) {
            $logger->causedBy($record->actor);
        } else {
            $logger->causedByAnonymous();
        }

        if ($record->subject !== null) {
            $logger->performedOn($record->subject);
        }

        $entry = $logger->log($record->event->value);

        return $entry instanceof AuditEntry ? $entry : throw new LogicException('The audit log is disabled; audited actions cannot run.');
    }
}
