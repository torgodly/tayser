<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Catalog\BundleStatus;
use App\Enums\Plans\PlanDuration;
use App\Models\Concerns\HasPublicId;
use App\Support\Money\Lyd;
use Database\Factories\BundleFactory;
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
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A merchant's bundle of 2–5 products sold at its own merchant prices (MW-2.4). At most three
 * are active per merchant; a sold-out item stops it automatically until restocked. Its images
 * are media on the private disk, like product images, and it can be bought as an order line.
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property string $name
 * @property int $merchant_installment_amount
 * @property int|null $merchant_cash_amount
 * @property Collection<int, PlanDuration> $plan_months
 * @property BundleStatus $status
 * @property Carbon|null $auto_stopped_at
 * @property int|null $last_edited_by_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant $merchant
 * @property-read int|null $open_orders_count
 */
#[Fillable(['name', 'merchant_installment_amount', 'merchant_cash_amount', 'plan_months', 'status', 'auto_stopped_at'])]
#[Hidden(['merchant_installment_amount', 'merchant_cash_amount'])]
#[RouteKey('public_id')]
class Bundle extends Model implements HasMedia
{
    /** @use HasFactory<BundleFactory> */
    use HasFactory, HasPublicId, InteractsWithMedia;

    public const string IMAGES = 'images';

    public const int MAX_ACTIVE_PER_MERCHANT = 3;

    public const int MIN_ITEMS = 2;

    public const int MAX_ITEMS = 5;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'merchant_cash_amount' => null,
        'status' => 'stopped',
        'auto_stopped_at' => null,
        'last_edited_by_id' => null,
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'merchant_installment_amount' => 'integer',
            'merchant_cash_amount' => 'integer',
            'plan_months' => AsEnumCollection::of(PlanDuration::class),
            'status' => BundleStatus::class,
            'auto_stopped_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::IMAGES)->useDisk('local')->acceptsMimeTypes(Product::IMAGE_MIME_TYPES);
    }

    /**
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'bundle_items');
    }

    /**
     * Order lines that bought this bundle.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lastEditedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', BundleStatus::Active);
    }

    public function isActive(): bool
    {
        return $this->status === BundleStatus::Active;
    }

    public function merchantInstallmentPrice(): Lyd
    {
        return Lyd::ofDirham($this->merchant_installment_amount);
    }

    public function merchantCashPrice(): ?Lyd
    {
        return $this->merchant_cash_amount === null ? null : Lyd::ofDirham($this->merchant_cash_amount);
    }

    /**
     * @return list<PlanDuration>
     */
    public function planDurations(): array
    {
        return array_values($this->plan_months->all());
    }
}
