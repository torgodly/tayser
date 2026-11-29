<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Catalog\ProductFilter;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Organizations\MerchantStatus;
use App\Enums\Plans\PlanDuration;
use App\Models\Concerns\HasPublicId;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Catalog\ProductStatus\Draft;
use App\States\Catalog\ProductStatus\ProductStatus;
use App\States\Catalog\ProductStatus\Published;
use App\Support\Database\ContainsText;
use App\Support\Money\Lyd;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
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
 * @property int|null $last_edited_by_id
 * @property Carbon|null $last_edited_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([
    'name', 'sku', 'description', 'specs', 'merchant_installment_amount', 'merchant_cash_amount', 'compare_at_amount',
    'cost_amount', 'delivery_fee_amount', 'allowed_plan_months',
])]
#[Hidden(['merchant_installment_amount', 'merchant_cash_amount', 'cost_amount', 'compare_at_amount'])]
#[RouteKey('public_id')]
class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasPublicId, HasStates, InteractsWithMedia;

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
        'hidden_by_id' => null, 'last_edited_by_id' => null, 'last_edited_at' => null,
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
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
            'hidden_by_tayser_at' => 'datetime',
            'last_edited_at' => 'datetime',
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
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position')->orderBy('id');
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

    /**
     * Products a customer may see: published, not hidden by Tayser, from an active store, in an
     * active category that is sellable now (a cash-only category vanishes while cash is off).
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleToCustomers(Builder $query, CashPurchaseMode $mode): void
    {
        $query->whereState('status', Published::class)
            ->whereNull('hidden_by_tayser_at')
            ->whereHas('merchant', fn (Builder $merchant) => $merchant->where('status', MerchantStatus::Active))
            ->whereHas('category', function (Builder $category) use ($mode): void {
                $category->where('is_active', true)->where(function (Builder $sellable) use ($mode): void {
                    $sellable->where('installments_allowed', true);

                    match ($mode) {
                        CashPurchaseMode::Off => null,
                        CashPurchaseMode::All => $sellable->orWhere('cash_allowed', true),
                        CashPurchaseMode::SelectedMerchants => $sellable->orWhere(fn (Builder $cash) => $cash
                            ->where('cash_allowed', true)
                            ->whereExists(fn ($merchant) => $merchant->selectRaw('1')->from('merchants')
                                ->whereColumn('merchants.id', 'products.merchant_id')->where('merchants.is_cash_enabled', true))),
                    };
                });
            });
    }

    /**
     * One MW-2.0 KPI tab; "running low" looks at the given branch only when one is given.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInCatalogTab(Builder $query, string $tab, ?int $branchId = null): void
    {
        $inBranch = fn (Builder $stocks) => $stocks->when($branchId !== null, fn (Builder $scoped) => $scoped->where('branch_id', $branchId));

        match ($tab) {
            ProductFilter::DRAFTS => $query->whereState('status', Draft::class),
            ProductFilter::PUBLISHED => $query->whereState('status', Published::class),
            ProductFilter::ARCHIVED => $query->whereState('status', Archived::class),
            ProductFilter::CASH_ONLY => $query->whereNotState('status', Archived::class)
                ->whereHas('category', fn (Builder $category) => $category->where('installments_allowed', false)),
            ProductFilter::RUNNING_LOW => $query->whereNotState('status', Archived::class)->where(fn (Builder $low) => $low
                ->whereHas('stocks', fn (Builder $stocks) => $inBranch($stocks->runningLow()))
                ->orWhereDoesntHave('stocks', $inBranch)),
            default => $query->whereNotState('status', Archived::class),
        };
    }

    /**
     * Name or SKU contains the search term (MW-2.0 search).
     *
     * @param  Builder<self>  $query
     */
    public function scopeMatching(Builder $query, ?string $search): void
    {
        $term = trim((string) $search);

        if ($term !== '') {
            $query->where(function (Builder $match) use ($term): void {
                ContainsText::where($match, 'name', $term);
                ContainsText::orWhere($match, 'sku', $term);
            });
        }
    }

    public function isHiddenByTayser(): bool
    {
        return $this->hidden_by_tayser_at !== null;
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
