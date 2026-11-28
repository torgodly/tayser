<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Catalog\ProductReportStatus;
use App\Enums\Catalog\ProductReportType;
use App\Models\Concerns\HasPublicId;
use Database\Factories\ProductReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A customer's report on a product (A-6.1 «بلاغ عن منتج»): Tayser hides the product or dismisses
 * the report.
 *
 * @property int $id
 * @property string $public_id
 * @property int $product_id
 * @property string $reporter_type
 * @property int $reporter_id
 * @property ProductReportType $type
 * @property string|null $note
 * @property ProductReportStatus $status
 * @property int|null $resolved_by_id
 * @property Carbon|null $resolved_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Product $product
 */
#[Fillable(['type', 'note', 'status', 'resolved_at'])]
#[RouteKey('public_id')]
class ProductReport extends Model
{
    /** @use HasFactory<ProductReportFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'note' => null,
        'status' => 'open',
        'resolved_by_id' => null,
        'resolved_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProductReportType::class,
            'status' => ProductReportStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function reporter(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', ProductReportStatus::Open);
    }

    public function isOpen(): bool
    {
        return $this->status === ProductReportStatus::Open;
    }
}
