<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\InstallmentPlan;
use App\Models\LimitIncreaseRequest;
use App\Models\Order;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A store's sales records (Orders, Plans and Limit increases domains).
 */
trait HasSales
{
    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<InstallmentPlan, $this>
     */
    public function installmentPlans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class);
    }

    /**
     * Limit increases asked for by this store (MW8, B-4).
     *
     * @return HasMany<LimitIncreaseRequest, $this>
     */
    public function limitIncreaseRequests(): HasMany
    {
        return $this->hasMany(LimitIncreaseRequest::class);
    }
}
