<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderNotice;
use App\Models\Customer;
use App\Models\Order;
use App\States\Orders\OrderStatus\CancelledByCustomer;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Preparing;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step: cancels an order before the merchant accepted it, while it is on hold, or after
 * a partial acceptance (GS5-03, MW-3.4 «ألغاه الزبون»), also when the store already started
 * preparing it (the operations setting `prepare_before_customer_confirms`). Stock and capacity come back and the
 * merchant is told. An accepted order can no longer be cancelled here.
 */
class CancelOrderByCustomer
{
    use AsAction;

    public function handle(Customer $customer, Order $order): Order
    {
        if ($order->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($customer, $order): Order {
            $locked = OrderLifecycle::lock($order);
            OrderLifecycle::ensureIn($locked, [NewOrder::class, OnHold::class, PartiallyRejected::class, Preparing::class], CancelledByCustomer::class);
            OrderLifecycle::close($locked, CancelledByCustomer::class, OrderEventType::CancelledByCustomer, $customer);
            NotifyOrderTeam::run($locked, OrderNotice::CustomerCancelled);

            return $locked;
        });
    }
}
