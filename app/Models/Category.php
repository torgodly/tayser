<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Governance\CashPurchaseMode;
use App\Models\Concerns\HasPublicId;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A Tayser product category (A-6.2). A cash-only category never sells on installments and
 * disappears from the app while cash is off; an installment-only one never shows a cash price.
 *
 * @property int $id
 * @property string $public_id
 * @property string $name_ar
 * @property string $name_en
 * @property bool $installments_allowed
 * @property bool $cash_allowed
 * @property bool $is_active
 * @property int|null $last_changed_by_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['name_ar', 'name_en', 'installments_allowed', 'cash_allowed', 'is_active'])]
#[RouteKey('public_id')]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'installments_allowed' => true,
        'cash_allowed' => true,
        'is_active' => true,
        'last_changed_by_id' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'installments_allowed' => 'boolean',
            'cash_allowed' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lastChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_changed_by_id');
    }

    public function isCashOnly(): bool
    {
        return ! $this->installments_allowed;
    }

    public function isInstallmentOnly(): bool
    {
        return ! $this->cash_allowed;
    }

    /**
     * Whether a merchant can sell anything in this category right now: a cash-only category
     * needs cash to be open for that merchant (A-6.2).
     */
    public function isSellableBy(Merchant $merchant, CashPurchaseMode $mode): bool
    {
        return $this->is_active && ($this->installments_allowed || $merchant->acceptsCash($mode));
    }

    public function name(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'en' ? $this->name_en : $this->name_ar;
    }
}
