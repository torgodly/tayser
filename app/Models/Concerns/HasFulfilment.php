<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\CashCollection;
use App\Models\Delivery;
use App\Models\OrderRating;
use App\Models\PickupCode;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An order's fulfilment records (Fulfilment domain): its handover code, delivery attempts, the
 * cash of a cash order and the customer's rating. Kept apart from Order so each domain owns its
 * relationships.
 */
trait HasFulfilment
{
    /**
     * @return HasOne<PickupCode, $this>
     */
    public function pickupCode(): HasOne
    {
        return $this->hasOne(PickupCode::class);
    }

    /**
     * @return HasMany<Delivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    /**
     * The newest delivery attempt, the one that describes where the order is.
     *
     * @return HasOne<Delivery, $this>
     */
    public function latestDelivery(): HasOne
    {
        return $this->hasOne(Delivery::class)->ofMany('attempt_no', 'max');
    }

    /**
     * @return HasOne<CashCollection, $this>
     */
    public function cashCollection(): HasOne
    {
        return $this->hasOne(CashCollection::class);
    }

    /**
     * @return HasOne<OrderRating, $this>
     */
    public function rating(): HasOne
    {
        return $this->hasOne(OrderRating::class);
    }
}
