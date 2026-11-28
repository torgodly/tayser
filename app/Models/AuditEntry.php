<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AuditEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use LogicException;
use Spatie\Activitylog\Models\Activity;

/**
 * One append-only audit-log entry (spatie/laravel-activitylog). Updates and deletes through the
 * model are refused; retention pruning runs as a bulk query outside model events.
 */
class AuditEntry extends Activity
{
    /** @use HasFactory<AuditEntryFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Audit entries are append-only.'));
        static::deleting(fn (): never => throw new LogicException('Audit entries are append-only.'));
    }
}
