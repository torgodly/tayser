<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\OrderEventType;
use App\Models\Order;
use App\Models\User;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\Preparing;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The merchant starts preparing an accepted order («قيد التجهيز», MW-3.0). Optional: an accepted
 * order may also be marked ready directly.
 */
class StartPreparingOrder
{
    use AsAction;

    public function handle(User $actor, Order $order): Order
    {
        Gate::forUser($actor)->authorize('respond', $order);

        return DB::transaction(function () use ($actor, $order): Order {
            $locked = OrderLifecycle::lock($order);
            OrderLifecycle::ensureIn($locked, [Accepted::class], Preparing::class);

            return OrderLifecycle::move($locked, Preparing::class, OrderEventType::Preparing, $actor);
        });
    }
}
