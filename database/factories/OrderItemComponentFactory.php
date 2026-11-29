<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\OrderItemComponent;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An item of a bundle order line: one piece of a variant per bundle bought.
 *
 * @extends Factory<OrderItemComponent>
 */
class OrderItemComponentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_item_id' => OrderItem::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'name' => 'سماعات JBL',
            'options' => null,
        ];
    }
}
