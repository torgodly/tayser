<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\AutoRejected;
use App\States\Orders\OrderStatus\CancelledByCustomer;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\States\Orders\OrderStatus\Preparing;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\Rejected;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Orders shaped like the rules' example: 4,500.00 over 12 × 375.00 at 20%, waiting at a branch.
 * Factory orders have no lines, stock or holds; tests of the flows place real orders through
 * the actions (tests/Support/Orders.php). States cover each status for list and policy tests.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'merchant_id' => fn (array $attributes): int => Branch::query()->findOrFail((int) $attributes['branch_id'])->merchant_id,
            'customer_id' => Customer::factory()->active(),
            'reference' => fn (): string => 'TS-'.fake()->unique()->numberBetween(10_000, 99_999),
            'source' => OrderSource::App,
            'payment_type' => PaymentType::Installment,
            'fulfilment' => FulfilmentMethod::Pickup,
            'plan_months' => PlanDuration::TwelveMonths,
            'rate_bps' => 2000,
            'total_amount' => 4_500_000,
            'merchant_total_amount' => 3_750_000,
            'monthly_amount' => 375_000,
            'schedule' => array_fill(0, 12, 375_000),
            'status' => NewOrder::class,
            'respond_by' => now()->addHours(24),
        ];
    }

    public function cash(): static
    {
        return $this->state(['payment_type' => PaymentType::Cash, 'plan_months' => null, 'monthly_amount' => null, 'schedule' => null, 'total_amount' => 3_960_000, 'merchant_total_amount' => 3_600_000]);
    }

    public function inStore(): static
    {
        return $this->state(['source' => OrderSource::InStore]);
    }

    public function accepted(): static
    {
        return $this->state(['status' => Accepted::class, 'accepted_at' => now()]);
    }

    public function preparing(): static
    {
        return $this->state(['status' => Preparing::class, 'accepted_at' => now()]);
    }

    public function ready(): static
    {
        return $this->state(['status' => Ready::class, 'accepted_at' => now(), 'ready_at' => now()]);
    }

    public function delivered(): static
    {
        return $this->state(['status' => Delivered::class, 'accepted_at' => now(), 'ready_at' => now(), 'delivered_at' => now()]);
    }

    public function rejected(OrderRejectionReason $reason = OrderRejectionReason::OutOfStock): static
    {
        return $this->state(['status' => Rejected::class, 'rejection_reason' => $reason, 'closed_at' => now()]);
    }

    public function autoRejected(): static
    {
        return $this->state(['status' => AutoRejected::class, 'rejection_reason' => OrderRejectionReason::NoReply, 'closed_at' => now()]);
    }

    public function cancelledByCustomer(): static
    {
        return $this->state(['status' => CancelledByCustomer::class, 'closed_at' => now()]);
    }

    public function onHold(OrderHoldReason $reason = OrderHoldReason::OutOfStock): static
    {
        return $this->state(['status' => OnHold::class, 'held_from' => NewOrder::$name, 'hold_reason' => $reason]);
    }
}
