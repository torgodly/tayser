<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Governance\SensitiveField;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonInterface;
use Database\Factories\SensitiveRevealFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A 5-minute, per-user, per-field window in which one masked value is shown (ADR 0003 §4).
 *
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property string $subject_type
 * @property int $subject_id
 * @property SensitiveField $field
 * @property string $reason
 * @property Carbon $expires_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['field', 'reason', 'expires_at'])]
#[RouteKey('public_id')]
class SensitiveReveal extends Model
{
    /** @use HasFactory<SensitiveRevealFactory> */
    use HasFactory, HasPublicId;

    public const int LIFETIME_SECONDS = 300;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'field' => SensitiveField::class,
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActiveAt(Builder $query, CarbonInterface $now): void
    {
        $query->where('expires_at', '>', $now);
    }
}
