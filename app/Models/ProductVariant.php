<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasReplacementRequests;
use App\Support\Money\Lyd;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A sellable option of a product, e.g. {"اللون": "أسود", "السعة": "256GB"}. Null prices fall
 * back to the product's merchant prices.
 *
 * @property int $id
 * @property string $public_id
 * @property int $product_id
 * @property array<string, string> $options
 * @property string|null $sku
 * @property int|null $merchant_installment_amount
 * @property int|null $merchant_cash_amount
 * @property int $position
 * @property Carbon|null $archived_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Product $product
 */
#[Fillable(['options', 'sku', 'merchant_installment_amount', 'merchant_cash_amount', 'position'])]
#[Hidden(['merchant_installment_amount', 'merchant_cash_amount'])]
#[RouteKey('public_id')]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory, HasPublicId, HasReplacementRequests;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sku' => null,
        'merchant_installment_amount' => null,
        'merchant_cash_amount' => null,
        'position' => 0,
        'archived_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'merchant_installment_amount' => 'integer',
            'merchant_cash_amount' => 'integer',
            'position' => 'integer',
            'archived_at' => 'datetime',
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
     * @return HasMany<BranchStock, $this>
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(BranchStock::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<OrderItemComponent, $this>
     */
    public function orderItemComponents(): HasMany
    {
        return $this->hasMany(OrderItemComponent::class);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function merchantInstallmentPrice(): ?Lyd
    {
        return $this->merchant_installment_amount === null
            ? $this->product->merchantInstallmentPrice()
            : Lyd::ofDirham($this->merchant_installment_amount);
    }

    public function merchantCashPrice(): ?Lyd
    {
        return $this->merchant_cash_amount === null
            ? $this->product->merchantCashPrice()
            : Lyd::ofDirham($this->merchant_cash_amount);
    }

    /**
     * The options joined for display, e.g. «256GB · أسود».
     */
    public function optionsLabel(): string
    {
        return implode(' · ', array_values($this->options));
    }
}
