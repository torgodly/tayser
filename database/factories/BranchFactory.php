<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Organizations\BranchAcceptanceMode;
use App\Enums\Organizations\BranchStatus;
use App\Models\Branch;
use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'name' => fake()->city(),
            'address' => fake()->streetAddress(),
            'acceptance_mode' => BranchAcceptanceMode::Manual,
            'response_hours' => 24,
            'status' => BranchStatus::Active,
        ];
    }

    public function settingUp(): static
    {
        return $this->state(['status' => BranchStatus::SettingUp]);
    }

    public function inactive(): static
    {
        return $this->state(['status' => BranchStatus::Inactive]);
    }
}
