<?php

declare(strict_types=1);

namespace App\Support\Audit;

use LogicException;
use Spatie\Activitylog\Actions\CleanActivityLogAction;

/**
 * Configured as activitylog's clean action: the audit log is kept forever (ADR 0005), so
 * `activitylog:clean` refuses to delete anything.
 */
final class RefuseAuditLogCleaning extends CleanActivityLogAction
{
    public function execute(int $maxAgeInDays, ?string $logName = null): int
    {
        throw new LogicException('The audit log is append-only and kept forever; it cannot be cleaned.');
    }
}
