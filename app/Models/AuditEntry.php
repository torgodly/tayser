<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Database\AppendOnlyBuilder;
use Database\Factories\AuditEntryFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Spatie\Activitylog\Models\Activity;

/**
 * One append-only audit-log entry (spatie/laravel-activitylog, configured as its activity model).
 * Model updates and deletes, builder updates and deletes, and (via triggers) raw SQL are refused.
 *
 * @property int|null $organization_id
 */
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
class AuditEntry extends Activity
{
    /** @use HasFactory<AuditEntryFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Audit entries are append-only.'));
        static::deleting(fn (): never => throw new LogicException('Audit entries are append-only.'));
    }

    /**
     * The organization whose audit view shows this entry (the actor's, or the subject's for system events).
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
