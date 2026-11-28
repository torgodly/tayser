<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Catalog\StockMovementType;
use App\Models\BranchStock;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_stock_id' => BranchStock::factory(),
            'type' => StockMovementType::Adjust,
            'quantity' => 1,
            'reference' => 'adjustment:'.Str::ulid(),
        ];
    }
}
