<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Risk\RiskFlagStatus;
use App\Enums\Risk\RiskFlagType;
use App\Models\Customer;
use App\Models\RiskFlag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active three-failures flag.
 *
 * @extends Factory<RiskFlag>
 */
class RiskFlagFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory()->active(),
            'type' => RiskFlagType::ThreeFailures,
            'status' => RiskFlagStatus::Active,
            'failure_count' => 3,
            'raised_at' => now(),
        ];
    }

    public function lifted(): static
    {
        return $this->state(['status' => RiskFlagStatus::Lifted, 'lifted_at' => now()]);
    }
}
