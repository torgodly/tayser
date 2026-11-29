<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Orders\OrderItemStatus;
use App\Enums\Orders\OrderRejectionReason;
use App\Enums\Plans\PlanDuration;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A line of the rules' example: سامسونج A55 at 3,750.00 (customer 4,500.00, 12 × 375.00).
 *
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'name' => 'سامسونج Galaxy A55',
            'quantity' => 1,
            'rate_bps' => 2000,
            'merchant_installment_unit_amount' => 3_750_000,
            'merchant_cash_unit_amount' => 3_600_000,
            'customer_installment_unit_amount' => 4_500_000,
            'customer_cash_unit_amount' => 3_960_000,
            'unit_amount' => 4_500_000,
            'line_amount' => 4_500_000,
            'plan_months' => PlanDuration::TwelveMonths,
            'monthly_amount' => 375_000,
            'schedule' => array_fill(0, 12, 375_000),
            'status' => OrderItemStatus::Pending,
        ];
    }

    public function rejected(OrderRejectionReason $reason = OrderRejectionReason::OutOfStock): static
    {
        return $this->state(['status' => OrderItemStatus::Rejected, 'rejection_reason' => $reason]);
    }
}
