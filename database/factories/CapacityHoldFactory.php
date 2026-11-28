<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Customers\CapacityHoldStatus;
use App\Models\CapacityHold;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Holds default to the customer itself as holder only so the factory stands alone; the Orders
 * domain holds for its orders.
 *
 * @extends Factory<CapacityHold>
 */
class CapacityHoldFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory()->active(),
            'holder_type' => 'customer',
            'holder_id' => fn (array $attributes) => $attributes['customer_id'],
            'monthly_amount' => 375_000,
            'status' => CapacityHoldStatus::Held,
        ];
    }

    public function released(): static
    {
        return $this->state(['status' => CapacityHoldStatus::Released, 'released_at' => now()]);
    }
}
