<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Organizations\MerchantStatus;
use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Merchant>
 */
class MerchantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'legal_name' => "{$name} LLC",
            'trade_name' => $name,
            'rate_bps' => 2000,
            'is_cash_enabled' => false,
            'status' => MerchantStatus::Active,
        ];
    }

    public function pendingActivation(): static
    {
        return $this->state(['status' => MerchantStatus::PendingActivation]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => MerchantStatus::Suspended, 'suspension_reason' => 'Unpaid Tayser invoice']);
    }

    public function cashEnabled(): static
    {
        return $this->state(['is_cash_enabled' => true]);
    }
}
