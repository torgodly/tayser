<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Bank;
use App\Models\MonthClose;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A closed month with no installments.
 *
 * @extends Factory<MonthClose>
 */
class MonthCloseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_id' => Bank::factory(),
            'month' => now()->startOfMonth()->toDateString(),
            'succeeded_count' => 0,
            'succeeded_amount' => 0,
            'failed_count' => 0,
            'failed_amount' => 0,
            'closed_by_id' => User::factory(),
            'closed_at' => now(),
        ];
    }
}
