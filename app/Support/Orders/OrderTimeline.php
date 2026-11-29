<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Enums\Orders\OrderEventType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\User;

/**
 * Appends a step to an order's timeline with its actor: staff, the customer, or the system (null).
 */
final class OrderTimeline
{
    /**
     * @param  array<string, mixed>  $payload  public ids, codes and amounts only
     */
    public static function record(Order $order, OrderEventType $type, User|Customer|null $actor = null, array $payload = []): OrderEvent
    {
        $event = new OrderEvent(['type' => $type, 'payload' => $payload]);
        $event->order()->associate($order);
        $event->actor()->associate($actor);
        $event->save();

        return $event;
    }
}
