<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Catalog\GrammaticalGender;
use App\Enums\Plans\PlanDuration;
use App\Models\Concerns\HasCatalogScopes;
use App\Models\Concerns\HasPublicId;
use App\States\Catalog\ProductStatus\ProductStatus;
use App\Support\Money\Lyd;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\ModelStates\HasStates;

/**
 * A merchant's product with its two merchant prices (rules R2.2). Merchant prices, cost and the
 * rate never reach customers: they see a CustomerPriceQuote only (R2.7).
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property int $category_id
 * @property string $name
 * @property string|null $noun the common noun the copy names it by («الغسالة»)
 * @property GrammaticalGender|null $grammatical_gender
 * @property string|null $sku
 * @property string|null $description
 * @property array<string, string>|null $specs
 * @property int|null $merchant_installment_amount
 * @property int|null $merchant_cash_amount
 * @property int|null $compare_at_amount
 * @property int|null $cost_amount
 * @property int|null $delivery_fee_amount
 * @property Collection<int, PlanDuration> $allowed_plan_months
 * @property ProductStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $archived_at
 * @property Carbon|null $hidden_by_tayser_at
 * @property string|null $hidden_reason
 * @property int|null $hidden_by_id
 * @property Carbon|null $hidden_by_merchant_at
 * @property string|null $brand
 * @property int|null $warranty_months
 * @property Carbon|null $price_changed_at
 * @property int|null $previous_installment_amount
 * @property int|null $previous_cash_amount
 * @property int|null $last_edited_by_id
 * @property Carbon|null $last_edited_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([
    'name', 'sku', 'description', 'specs', 'merchant_installment_amount', 'merchant_cash_amount', 'compare_at_amount',
    'cost_amount', 'delivery_fee_amount', 'allowed_plan_months', 'brand', 'warranty_months',
])]
#[Hidden(['merchant_installment_amount', 'merchant_cash_amount', 'cost_amount', 'compare_at_amount', 'previous_installment_amount', 'previous_cash_amount'])]
#[RouteKey('public_id')]
class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasCatalogScopes, HasFactory, HasPublicId, HasStates, InteractsWithMedia;

    public const string IMAGES = 'images';

    /** @var list<string> */
    public const array IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public const int IMAGE_MAX_KILOBYTES = 5120;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sku' => null, 'description' => null, 'specs' => null, 'merchant_installment_amount' => null,
        'merchant_cash_amount' => null, 'compare_at_amount' => null, 'cost_amount' => null, 'delivery_fee_amount' => null,
        'published_at' => null, 'archived_at' => null, 'hidden_by_tayser_at' => null, 'hidden_reason' => null,
        'hidden_by_id' => null, 'last_edited_by_id' => null, 'last_edited_at' => null, 'hidden_by_merchant_at' => null,
        'brand' => null, 'warranty_months' => null, 'price_changed_at' => null, 'previous_installment_amount' => null,
        'previous_cash_amount' => null,
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'specs' => 'array',
            'merchant_installment_amount' => 'integer',
            'merchant_cash_amount' => 'integer',
            'compare_at_amount' => 'integer',
            'cost_amount' => 'integer',
            'delivery_fee_amount' => 'integer',
            'allowed_plan_months' => AsEnumCollection::of(PlanDuration::class),
            'status' => ProductStatus::class,
            'grammatical_gender' => GrammaticalGender::class,
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
            'hidden_by_tayser_at' => 'datetime',
            'last_edited_at' => 'datetime',
            'hidden_by_merchant_at' => 'datetime',
            'warranty_months' => 'integer',
            'price_changed_at' => 'datetime',
            'previous_installment_amount' => 'integer',
            'previous_cash_amount' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::IMAGES)->useDisk('local')->acceptsMimeTypes(self::IMAGE_MIME_TYPES);
    }

    /**
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The variants on offer; a removed variant with history is archived and left out (MW-2.1).
     *
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->whereNull('archived_at')->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasManyThrough<BranchStock, ProductVariant, $this>
     */
    public function stocks(): HasManyThrough
    {
        return $this->hasManyThrough(BranchStock::class, ProductVariant::class);
    }

    /**
     * @return BelongsToMany<Bundle, $this>
     */
    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class, 'bundle_items');
    }

    /**
     * @return HasMany<ProductQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class);
    }

    /**
     * @return HasMany<ProductReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(ProductReport::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function hiddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lastEditedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by_id');
    }

    public function isHiddenByTayser(): bool
    {
        return $this->hidden_by_tayser_at !== null;
    }

    public function isHiddenByMerchant(): bool
    {
        return $this->hidden_by_merchant_at !== null;
    }

    /**
     * On sale to customers as far as the product itself goes: published and hidden neither by
     * Tayser nor by the store (the store, category and cash switch are checked by the scope).
     */
    public function isSellable(): bool
    {
        return $this->status->isOnSale() && ! $this->isHiddenByTayser() && ! $this->isHiddenByMerchant();
    }

    /**
     * Keeps the merchant prices being replaced and when (the MW-2.0 «تم تحديث السعر» badge).
     * Call before saving new prices; the actor and the before/after are in the audit log.
     */
    public function rememberPreviousPrices(?Lyd $installment, ?Lyd $cash): void
    {
        $this->forceFill([
            'price_changed_at' => now(),
            'previous_installment_amount' => $installment?->dirham(),
            'previous_cash_amount' => $cash?->dirham(),
        ]);
    }

    public function merchantInstallmentPrice(): ?Lyd
    {
        return $this->merchant_installment_amount === null ? null : Lyd::ofDirham($this->merchant_installment_amount);
    }

    public function merchantCashPrice(): ?Lyd
    {
        return $this->merchant_cash_amount === null ? null : Lyd::ofDirham($this->merchant_cash_amount);
    }

    /**
     * @return list<PlanDuration>
     */
    public function allowedPlanDurations(): array
    {
        return array_values($this->allowed_plan_months->all());
    }
}
