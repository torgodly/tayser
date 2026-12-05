<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Fulfilment\DriverStatus;
use App\Models\Concerns\HasPublicId;
use App\Support\Text\AbbreviatedName;
use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Propaganistas\LaravelPhone\Casts\E164PhoneNumberCast;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * A driver in the store's registry (MW-4.4). Not a user: no login and no app. The phone gets the
 * order details by SMS and is unique within the store. Drivers are ledger counterparties for the
 * cash they hold (ADR 0006 Ledger §2).
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property int $branch_id
 * @property string $name
 * @property PhoneNumber $phone
 * @property string|null $vehicle
 * @property DriverStatus $status
 * @property Carbon|null $suspended_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant $merchant
 * @property-read Branch $branch
 */
#[Fillable(['name', 'phone', 'vehicle'])]
#[Hidden(['id', 'merchant_id', 'branch_id'])]
#[RouteKey('public_id')]
class Driver extends Model
{
    /** @use HasFactory<DriverFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'vehicle' => null,
        'status' => 'active',
        'suspended_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phone' => E164PhoneNumberCast::class.':LY',
            'status' => DriverStatus::class,
            'suspended_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return HasMany<Delivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    /**
     * @return HasMany<CashCollection, $this>
     */
    public function cashCollections(): HasMany
    {
        return $this->hasMany(CashCollection::class);
    }

    /**
     * @return HasMany<DriverCashSettlement, $this>
     */
    public function cashSettlements(): HasMany
    {
        return $this->hasMany(DriverCashSettlement::class);
    }

    /**
     * «فرج ك.»: how lists, the board and the windows name the driver (MW-4.0, MW-4.4).
     */
    public function shortName(): string
    {
        return AbbreviatedName::of($this->name);
    }

    public function isActive(): bool
    {
        return $this->status === DriverStatus::Active;
    }

    /**
     * Drivers a staff member may see: their store's, and only their branch's when branch-bound.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $actor): void
    {
        $query->where('merchant_id', $actor->organization_id)
            ->when($actor->branch_id !== null, fn (Builder $scoped) => $scoped->where('branch_id', $actor->branch_id));
    }
}
