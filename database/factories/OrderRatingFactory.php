<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderRating;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A rating of a delivered order. It does not move the store's aggregate; RateOrder does.
 *
 * @extends Factory<OrderRating>
 */
class OrderRatingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->delivered(),
            'merchant_id' => fn (array $attributes): int => Order::query()->findOrFail((int) $attributes['order_id'])->merchant_id,
            'customer_id' => fn (array $attributes): int => Order::query()->findOrFail((int) $attributes['order_id'])->customer_id,
            'stars' => 5,
            'comment' => 'وصل الطلب بسرعة والتغليف ممتاز.',
        ];
    }
}
