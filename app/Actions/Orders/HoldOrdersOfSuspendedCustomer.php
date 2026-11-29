<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\PaymentType;
use App\Events\Customers\CustomerSuspended;
use App\Models\Customer;
use App\Models\Order;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Preparing;
use App\States\Orders\OrderStatus\Ready;
use App\Support\Orders\OrderHolds;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank suspended a customer (GS11-03, B-3.3): every open installment order not yet handed
 * over goes on hold with `customer_suspended`, so it cannot be accepted, prepared or handed over,
 * and both sides are told (GS5-06). The merchant may reject it, or resume it once the bank
 * reinstates the customer. Cash orders are not financed by the bank and carry on. Each order is
 * checked again under its lock (it may have moved on since it was selected); only the orders
 * actually held are counted.
 */
class HoldOrdersOfSuspendedCustomer
{
    use AsAction;

    public function __construct(private readonly OrderHolds $holds) {}

    public function handle(Customer $customer): int
    {
        $open = [NewOrder::$name, PartiallyRejected::$name, Accepted::$name, Preparing::$name, Ready::$name];
        $held = 0;

        $customer->orders()->whereIn('status', $open)->where('payment_type', PaymentType::Installment)
            ->lazyById()->each(function (Order $order) use (&$held, $open): void {
                $held += DB::transaction(function () use ($order, $open): int {
                    $locked = OrderLifecycle::lock($order);

                    if (! in_array($locked->status->getValue(), $open, true)) {
                        return 0;
                    }

                    $this->holds->hold($locked, OrderHoldReason::CustomerSuspended);

                    return 1;
                });
            });

        return $held;
    }

    public function asListener(CustomerSuspended $event): void
    {
        $this->handle($event->customer);
    }
}
