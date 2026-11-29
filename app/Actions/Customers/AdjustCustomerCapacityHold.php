<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Customers\CustomerRefusalReason;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\CapacityHold;
use App\Models\Customer;
use App\Support\Customers\LockedCustomer;
use App\Support\Money\Lyd;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Changes the monthly amount an active hold keeps, e.g. when the merchant rejects part of an
 * accepted order (docs/domain.md §8.3). The customer row is locked like a new hold; lowering always
 * succeeds, raising needs the difference to be available and refuses with `over_limit`.
 */
class AdjustCustomerCapacityHold
{
    use AsAction;

    public function __construct(private readonly CustomerCapacity $capacity) {}

    public function handle(Model $holder, Lyd $monthlyAmount): CapacityHold
    {
        if (! $monthlyAmount->isGreaterThan(Lyd::zero())) {
            throw new InvalidArgumentException('A hold must be a positive monthly amount; release it instead.');
        }

        return DB::transaction(function () use ($holder, $monthlyAmount): CapacityHold {
            $customerId = CapacityHold::query()->whereMorphedTo('holder', $holder)->value('customer_id');
            $customer = $customerId === null ? null : LockedCustomer::lock((int) $customerId);
            $hold = CapacityHold::query()->whereMorphedTo('holder', $holder)->lockForUpdate()->first();

            if ($customer === null || $hold === null || ! $hold->isHeld()) {
                throw new CustomerActionRefused(CustomerRefusalReason::NoActiveHold);
            }

            $increase = $monthlyAmount->minus($hold->monthlyAmount());

            if ($increase->isGreaterThan($this->capacity->available($customer))) {
                throw new CustomerActionRefused(CustomerRefusalReason::OverLimit);
            }

            $hold->forceFill(['monthly_amount' => $monthlyAmount->dirham()])->save();

            return $hold;
        });
    }
}
