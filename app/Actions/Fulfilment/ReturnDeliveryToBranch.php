<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Support\Fulfilment\DeliveryFlow;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store turns a delivery into a branch pickup (MW-4.1 «لا سائقين نشطين: … تحويل الطلب
 * لاستلام من الفرع»), for an order waiting for or assigned to a driver, or after a failure: the
 * customer is texted to collect it with their code within 3 days.
 */
class ReturnDeliveryToBranch
{
    use AsAction;

    public function handle(User $actor, Order $order): Delivery
    {
        Gate::forUser($actor)->authorize('fulfil', [Delivery::class, $order]);

        return DB::transaction(function () use ($actor, $order): Delivery {
            $locked = OrderLifecycle::lock($order);

            return DeliveryFlow::returnToBranch($locked, DeliveryFlow::currentAttempt($locked), $actor);
        });
    }
}
