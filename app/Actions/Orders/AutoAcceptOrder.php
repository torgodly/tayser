<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\OrderEventType;
use App\Models\Order;
use App\States\Orders\OrderStatus\Accepted;
use App\Support\Orders\OrderAcceptance;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A branch on automatic acceptance (MW-11.3, GS5-07) accepts a new order as soon as it arrives
 * when all its items are on sale at the branch; it then starts in preparation. When anything
 * blocks it, the order is held for the merchant to look at instead, with the reason.
 */
class AutoAcceptOrder
{
    use AsAction;

    public function __construct(private readonly OrderAcceptance $acceptance) {}

    public function handle(Order $order): Order
    {
        return $this->acceptance->decide($order, null, Accepted::class, function (Order $locked): void {
            OrderAcceptance::finalize($locked, null, OrderEventType::AutoAccepted);
        });
    }
}
