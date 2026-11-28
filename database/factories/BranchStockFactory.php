<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BranchStock>
 */
class BranchStockFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'branch_id' => Branch::factory(),
            'quantity' => 10,
            'reserved' => 0,
            'is_available' => true,
        ];
    }

    public function low(): static
    {
        return $this->state(['quantity' => 2, 'reserved' => 0]);
    }

    public function soldOut(): static
    {
        return $this->state(['quantity' => 0, 'reserved' => 0]);
    }

    public function switchedOff(): static
    {
        return $this->state(['is_available' => false]);
    }
}
