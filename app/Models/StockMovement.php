<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Catalog\StockMovementType;
use App\Models\Concerns\HasPublicId;
use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One reserve, release, commit or adjustment of a branch stock row. `reference` is the
 * caller's idempotency key (e.g. `order_item:01J…`): the same type and reference twice is a
 * no-op.
 *
 * @property int $id
 * @property string $public_id
 * @property int $branch_stock_id
 * @property StockMovementType $type
 * @property int $quantity
 * @property string $reference
 * @property int|null $actor_id
 * @property Carbon $created_at
 */
#[Fillable(['type', 'quantity', 'reference'])]
class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use HasFactory, HasPublicId;

    public const null UPDATED_AT = null;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'actor_id' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BranchStock, $this>
     */
    public function branchStock(): BelongsTo
    {
        return $this->belongsTo(BranchStock::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
