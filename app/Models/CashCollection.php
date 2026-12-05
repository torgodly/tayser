<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Fulfilment\CashCollectionStatus;
use App\Models\Concerns\HasPublicId;
use App\Support\Money\Lyd;
use Database\Factories\CashCollectionFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * The cash of a delivered cash order (R7.5, MW-4.3): collected by the driver, who hands it to
 * the branch (a difference is recorded against the driver), or paid at the branch itself.
 * A difference is a shortfall (received less than expected, owed to the branch) or a surplus
 * (handed over in excess), both ≥ 0 and never netted against each other (MW4 QA M2).
 *
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property int $merchant_id
 * @property int $branch_id
 * @property int|null $driver_id
 * @property int $expected_amount
 * @property int|null $received_amount
 * @property int|null $shortfall_amount
 * @property int|null $surplus_amount
 * @property CashCollectionStatus $status
 * @property Carbon $collected_at
 * @property Carbon|null $received_at
 * @property int|null $received_by_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Order $order
 * @property-read Merchant $merchant
 * @property-read Branch $branch
 * @property-read Driver|null $driver
 * @property-read DriverCashSettlement|null $settlement
 */
#[Hidden(['id', 'order_id', 'merchant_id', 'branch_id', 'driver_id', 'received_by_id'])]
#[RouteKey('public_id')]
class CashCollection extends Model
{
    /** @use HasFactory<CashCollectionFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'driver_id' => null,
        'received_amount' => null,
        'shortfall_amount' => null,
        'surplus_amount' => null,
        'received_at' => null,
        'received_by_id' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expected_amount' => 'integer',
            'received_amount' => 'integer',
            'shortfall_amount' => 'integer',
            'surplus_amount' => 'integer',
            'status' => CashCollectionStatus::class,
            'collected_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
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
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_id');
    }

    /**
     * @return HasOne<DriverCashSettlement, $this>
     */
    public function settlement(): HasOne
    {
        return $this->hasOne(DriverCashSettlement::class);
    }

    public function expected(): Lyd
    {
        return Lyd::ofDirham($this->expected_amount);
    }

    /**
     * The recorded difference as the ledger signs it: positive for a shortfall, negative for a surplus.
     */
    public function signedDifference(): Lyd
    {
        return Lyd::ofDirham((int) $this->shortfall_amount)->minus(Lyd::ofDirham((int) $this->surplus_amount));
    }

    /**
     * The size of the recorded difference (≥ 0), whichever side it is on.
     */
    public function differenceAmount(): int
    {
        return (int) $this->shortfall_amount + (int) $this->surplus_amount;
    }

    /**
     * Cash a driver holds for the store: collected and not handed over yet.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithDriver(Builder $query): void
    {
        $query->whereNotNull('driver_id')->where('status', CashCollectionStatus::AwaitingCash);
    }

    /**
     * Differences recorded against a driver and not settled yet (MW-4.4).
     *
     * @param  Builder<self>  $query
     */
    public function scopeUnsettledDiscrepancy(Builder $query): void
    {
        $query->where('status', CashCollectionStatus::Discrepancy)->whereDoesntHave('settlement');
    }
}
