<?php

declare(strict_types=1);

namespace App\Support\Customers;

use App\Actions\Customers\AdjustCustomerCapacityHold;
use App\Actions\Customers\HoldCustomerCapacity;
use App\Actions\Customers\ReleaseCustomerCapacity;
use App\Contracts\Customers\CommittedObligations;
use App\Contracts\Customers\CustomerCapacity;
use App\Models\CapacityHold;
use App\Models\Customer;
use App\Support\Money\Lyd;
use Illuminate\Database\Eloquent\Model;

/**
 * Monthly capacity from the bank's limit, the Plans domain's committed installments and the open
 * holds. Holding and releasing are actions; this adapter is the contract other domains call.
 */
final readonly class CustomerCapacityLedger implements CustomerCapacity
{
    public function __construct(private CommittedObligations $obligations) {}

    public function available(Customer $customer): Lyd
    {
        if (! $customer->canPurchase()) {
            return Lyd::zero();
        }

        $held = Lyd::ofDirham((int) $customer->capacityHolds()->held()->sum('monthly_amount'));
        $available = $customer->monthlyLimit()->minus($this->obligations->monthlyTotal($customer))->minus($held);

        return $available->isNegative() ? Lyd::zero() : $available;
    }

    public function hold(Customer $customer, Model $holder, Lyd $monthlyAmount): CapacityHold
    {
        return HoldCustomerCapacity::run($customer, $holder, $monthlyAmount);
    }

    public function adjust(Model $holder, Lyd $monthlyAmount): CapacityHold
    {
        return AdjustCustomerCapacityHold::run($holder, $monthlyAmount);
    }

    public function release(Model $holder): void
    {
        ReleaseCustomerCapacity::run($holder);
    }
}
