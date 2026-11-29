<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderNotice;
use App\Models\Customer;
use App\Models\Order;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\Support\Orders\OrderAcceptance;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS5-03): continues a partly accepted order with the remaining items at the new
 * installment. The acceptance becomes final, the sale is posted and the merchant may prepare it.
 * Also used when the 24-hour window lapses without an answer (no customer actor then).
 */
class ContinuePartialOrder
{
    use AsAction;

    public function handle(?Customer $customer, Order $order): Order
    {
        if ($customer !== null && $order->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($customer, $order): Order {
            $locked = OrderLifecycle::lock($order);
            OrderLifecycle::ensureIn($locked, [PartiallyRejected::class], Accepted::class);
            $locked->forceFill(['customer_decision_by' => null]);
            OrderAcceptance::finalize($locked, $customer, OrderEventType::CustomerContinued);
            NotifyOrderTeam::run($locked, OrderNotice::CustomerContinued);

            return $locked;
        });
    }
}
