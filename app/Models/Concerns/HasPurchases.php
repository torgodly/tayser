<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\CapacityHold;
use App\Models\Checkout;
use App\Models\InstallmentPlan;
use App\Models\LimitIncreaseRequest;
use App\Models\Order;
use App\Models\OrderRating;
use App\Models\RiskFlag;
use App\Models\SaleSession;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer's buying records across domains (Customers, Orders, Sales, Plans, Risk, Limit
 * increases, Fulfilment): capacity holds, checkouts and orders, in-store sales, plans, flags,
 * limit requests and ratings. Kept apart from Customer so each domain owns its relationships.
 */
trait HasPurchases
{
    /**
     * @return HasMany<CapacityHold, $this>
     */
    public function capacityHolds(): HasMany
    {
        return $this->hasMany(CapacityHold::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Checkout, $this>
     */
    public function checkouts(): HasMany
    {
        return $this->hasMany(Checkout::class);
    }

    /**
     * @return HasMany<SaleSession, $this>
     */
    public function saleSessions(): HasMany
    {
        return $this->hasMany(SaleSession::class);
    }

    /**
     * @return HasMany<InstallmentPlan, $this>
     */
    public function installmentPlans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class);
    }

    /**
     * @return HasMany<RiskFlag, $this>
     */
    public function riskFlags(): HasMany
    {
        return $this->hasMany(RiskFlag::class);
    }

    /**
     * Limit increases asked for this customer (MW8, B-4).
     *
     * @return HasMany<LimitIncreaseRequest, $this>
     */
    public function limitIncreaseRequests(): HasMany
    {
        return $this->hasMany(LimitIncreaseRequest::class);
    }

    /**
     * @return HasMany<OrderRating, $this>
     */
    public function orderRatings(): HasMany
    {
        return $this->hasMany(OrderRating::class);
    }
}
