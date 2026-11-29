<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\OrderEventType;
use App\Events\Orders\OrderDelivered;
use App\Models\Order;
use App\Models\User;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\WithDriver;
use App\Support\Orders\OrderLedger;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\OrderStock;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The contract the Fulfilment domain calls once the handover is proven (pickup code or driver,
 * docs/domain.md §8.4): a ready order, or one with the driver, becomes delivered. The reserved
 * stock is committed, the sale moves to installment or cash revenue in the ledger, and
 * OrderDelivered is dispatched after commit for the Plans and TayserShare domains. Fulfilment
 * authorizes its actor and verifies the code before calling; calling twice changes nothing.
 */
class MarkOrderDelivered
{
    use AsAction;

    public function handle(Order $order, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $actor): Order {
            $locked = OrderLifecycle::lock($order);

            if ($locked->status instanceof Delivered) {
                return $locked;
            }

            OrderLifecycle::ensureIn($locked, [Ready::class, WithDriver::class], Delivered::class);
            $locked->forceFill(['delivered_at' => now()]);
            OrderLifecycle::move($locked, Delivered::class, OrderEventType::Delivered, $actor);
            OrderStock::commit(OrderLifecycle::openItems($locked));
            OrderLedger::postDelivery($locked);
            OrderDelivered::dispatch($locked);

            return $locked;
        });
    }
}
