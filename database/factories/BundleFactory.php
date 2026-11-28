<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Catalog\BundleStatus;
use App\Enums\Plans\PlanDuration;
use App\Models\Bundle;
use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Bundles default to stopped with no items; tests attach products with `hasAttached()` or the
 * CreateBundle action.
 *
 * @extends Factory<Bundle>
 */
class BundleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'name' => 'باقة '.fake()->unique()->word(),
            'merchant_installment_amount' => 4_000_000,
            'merchant_cash_amount' => null,
            'plan_months' => [PlanDuration::SixMonths, PlanDuration::TwelveMonths],
            'status' => BundleStatus::Stopped,
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => BundleStatus::Active]);
    }

    public function autoStopped(): static
    {
        return $this->state(['status' => BundleStatus::AutoStopped, 'auto_stopped_at' => now()]);
    }
}
