<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Customers\CapacityHoldStatus;
use App\Enums\Customers\CustomerRefusalReason;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\CapacityHold;
use App\Models\Customer;
use App\Support\Customers\LockedCustomer;
use App\Support\Money\Lyd;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Holds part of the customer's monthly capacity for a holder such as an accepted order
 * (docs/domain.md §8.3). The customer row is locked so concurrent holds can never exceed the
 * capacity together; a hold above what is available is refused with `over_limit` (§8.1).
 * Holding again for the same holder with the same amount returns the existing hold.
 */
class HoldCustomerCapacity
{
    use AsAction;

    public function __construct(private readonly CustomerCapacity $capacity) {}

    public function handle(Customer $customer, Model $holder, Lyd $monthlyAmount): CapacityHold
    {
        if (! $monthlyAmount->isGreaterThan(Lyd::zero())) {
            throw new InvalidArgumentException('A hold must be a positive monthly amount.');
        }

        return DB::transaction(function () use ($customer, $holder, $monthlyAmount): CapacityHold {
            $locked = LockedCustomer::lock($customer->id);
            $existing = CapacityHold::query()->whereMorphedTo('holder', $holder)->lockForUpdate()->first();

            if ($existing !== null) {
                return $this->replayed($existing, $monthlyAmount);
            }

            $this->ensureAffordable($locked, $monthlyAmount);

            $hold = new CapacityHold(['monthly_amount' => $monthlyAmount->dirham(), 'status' => CapacityHoldStatus::Held]);
            $hold->customer()->associate($locked);
            $hold->holder()->associate($holder)->save();

            return $hold;
        });
    }

    /**
     * Holding again for the same holder returns its hold only when nothing changed; a different
     * amount is a caller bug (use AdjustCustomerCapacityHold), never a silent no-op.
     */
    private function replayed(CapacityHold $existing, Lyd $monthlyAmount): CapacityHold
    {
        if (! $existing->isHeld()) {
            throw new CustomerActionRefused(CustomerRefusalReason::HolderAlreadyReleased);
        }

        if (! $existing->monthlyAmount()->equals($monthlyAmount)) {
            throw new LogicException('This holder already holds a different monthly amount.');
        }

        return $existing;
    }

    private function ensureAffordable(Customer $customer, Lyd $monthlyAmount): void
    {
        if (! $customer->status->canPurchase()) {
            throw new CustomerActionRefused(CustomerRefusalReason::NotActive);
        }

        if ($customer->installmentBlockReason() !== null) {
            throw new CustomerActionRefused(CustomerRefusalReason::PurchaseBlocked);
        }

        if ($monthlyAmount->isGreaterThan($this->capacity->available($customer))) {
            throw new CustomerActionRefused(CustomerRefusalReason::OverLimit);
        }
    }
}
