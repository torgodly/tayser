<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Enums\Customers\CapacityHoldStatus;
use App\Models\CapacityHold;
use Illuminate\Database\Eloquent\Model;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Gives a holder's monthly capacity back to the customer: an order was rejected, expired or
 * cancelled, or its installment plan now commits the amount. Idempotent: releasing twice, or a
 * holder without a hold, changes nothing.
 */
class ReleaseCustomerCapacity
{
    use AsAction;

    public function handle(Model $holder): ?CapacityHold
    {
        $hold = CapacityHold::query()->whereMorphedTo('holder', $holder)->first();

        if ($hold === null) {
            return null;
        }

        CapacityHold::query()->whereKey($hold->id)->where('status', CapacityHoldStatus::Held)
            ->update(['status' => CapacityHoldStatus::Released, 'released_at' => now()]);

        return $hold->refresh();
    }
}
