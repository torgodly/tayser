<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsAppendOnly;
use App\Support\Database\AppendOnlyBuilder;
use Database\Factories\ShareAccrualReversalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The mark that a share accrual was reversed, written once together with the reversal of its
 * journal entries; the accrual itself stays as it was (append-only).
 *
 * @property int $id
 * @property string $public_id
 * @property int $share_accrual_id
 * @property string $reason
 * @property int|null $reversed_by_id
 * @property Carbon $reversed_at
 * @property Carbon $created_at
 */
#[Fillable(['reason', 'reversed_at'])]
#[Hidden(['id', 'share_accrual_id', 'reversed_by_id'])]
#[RouteKey('public_id')]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
class ShareAccrualReversal extends Model
{
    /** @use HasFactory<ShareAccrualReversalFactory> */
    use HasFactory, HasPublicId, IsAppendOnly;

    public const null UPDATED_AT = null;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'reversed_by_id' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reversed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ShareAccrual, $this>
     */
    public function accrual(): BelongsTo
    {
        return $this->belongsTo(ShareAccrual::class, 'share_accrual_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by_id');
    }
}
