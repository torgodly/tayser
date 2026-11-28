<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Organizations\BankIntegrationMode;
use App\Enums\Organizations\BankLimitPolicy;
use App\Enums\Organizations\BankStatus;
use App\Models\Bank;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bank>
 */
class BankFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'code' => fake()->unique()->bothify('BNK-####'),
            'integration_mode' => BankIntegrationMode::Manual,
            'deduction_day' => 25,
            'retry_day' => 28,
            'transfer_day' => 1,
            'limit_policy' => BankLimitPolicy::FixedRatio,
            'base_ratio_bps' => 3300,
            'officer_limit_ratio_bps' => 5000,
            'status' => BankStatus::Active,
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => BankStatus::Suspended]);
    }

    public function viaApi(): static
    {
        return $this->state(['integration_mode' => BankIntegrationMode::Api]);
    }
}
