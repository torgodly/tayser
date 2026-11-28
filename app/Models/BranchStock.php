<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Catalog\StockLevel;
use App\Models\Concerns\HasPublicId;
use Database\Factories\BranchStockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * How many pieces of a variant a branch holds and how many are reserved by accepted orders.
 * Available (MW-2.0 «المتاح بعد المحجوز») = quantity − reserved, or 0 while the branch has
 * switched the variant off.
 *
 * @property int $id
 * @property string $public_id
 * @property int $product_variant_id
 * @property int $branch_id
 * @property int $quantity
 * @property int $reserved
 * @property bool $is_available
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read ProductVariant $variant
 * @property-read Branch $branch
 */
#[Fillable(['quantity', 'reserved', 'is_available'])]
#[RouteKey('public_id')]
class BranchStock extends Model
{
    /** @use HasFactory<BranchStockFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'quantity' => 0,
        'reserved' => 0,
        'is_available' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reserved' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Rows that are out of stock or have fewer than 3 available (MW-2.0 «نفد وقارب»).
     *
     * @param  Builder<self>  $query
     */
    public function scopeRunningLow(Builder $query): void
    {
        $query->where(fn (Builder $low) => $low
            ->where('is_available', false)
            ->orWhereRaw('quantity - reserved < ?', [StockLevel::LOW_THRESHOLD]));
    }

    public function available(): int
    {
        return $this->is_available ? max(0, $this->quantity - $this->reserved) : 0;
    }

    public function level(): StockLevel
    {
        return StockLevel::forAvailable($this->available());
    }
}
