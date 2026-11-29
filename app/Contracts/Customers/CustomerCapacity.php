<?php

declare(strict_types=1);

namespace App\Contracts\Customers;

use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\CapacityHold;
use App\Models\Customer;
use App\Support\Money\Lyd;
use Illuminate\Database\Eloquent\Model;

/**
 * The customer's monthly capacity, as other domains see it (docs/domain.md §8.1, §8.3):
 * the bank-granted monthly limit, minus the monthly installments of active plans, minus what
 * accepted orders currently hold. Orders hold capacity on acceptance and release it on rejection
 * or expiry, or when the plan created at delivery takes over.
 */
interface CustomerCapacity
{
    /**
     * What the customer can still commit per month; zero when they may not buy.
     */
    public function available(Customer $customer): Lyd;

    /**
     * Holds a monthly amount for the holder (one hold per holder; holding again returns the same
     * hold). Refuses with `over_limit` when the amount exceeds what is available, and when the
     * customer may not buy.
     *
     * @throws CustomerActionRefused
     */
    public function hold(Customer $customer, Model $holder, Lyd $monthlyAmount): CapacityHold;

    /**
     * Changes the holder's active hold to a new monthly amount, e.g. when part of an order is
     * rejected. Raising it refuses with `over_limit` beyond what is available.
     *
     * @throws CustomerActionRefused
     */
    public function adjust(Model $holder, Lyd $monthlyAmount): CapacityHold;

    /**
     * Releases the holder's hold; releasing twice, or a holder without one, does nothing.
     */
    public function release(Model $holder): void;
}
