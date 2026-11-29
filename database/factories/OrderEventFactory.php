<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Orders\OrderEventType;
use App\Models\Order;
use App\Models\OrderEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A system step on an order's timeline.
 *
 * @extends Factory<OrderEvent>
 */
class OrderEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'type' => OrderEventType::Placed,
            'payload' => [],
        ];
    }
}
