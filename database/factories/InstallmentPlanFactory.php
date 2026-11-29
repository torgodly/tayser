<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Customer;
use App\Models\InstallmentPlan;
use App\Models\Order;
use App\States\Plans\InstallmentPlanStatus\Active;
use App\States\Plans\InstallmentPlanStatus\Completed;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A plan for a delivered 12 × 375.00 order at 20% (the rules' example), starting next month. Installments are not created; plans for flows come from CreateInstallmentPlan.
 *
 * @extends Factory<InstallmentPlan>
 */
class InstallmentPlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->delivered(),
            'customer_id' => fn (array $attributes): int => Order::query()->findOrFail((int) $attributes['order_id'])->customer_id,
            'merchant_id' => fn (array $attributes): int => Order::query()->findOrFail((int) $attributes['order_id'])->merchant_id,
            'bank_id' => fn (array $attributes): int => (int) Customer::query()->findOrFail((int) $attributes['customer_id'])->bank_id,
            'months' => 12,
            'monthly_amount' => 375_000,
            'total_amount' => 4_500_000,
            'rate_bps' => 2000,
            'starts_on' => now()->addMonthNoOverflow()->setDay(25)->toDateString(),
            'ends_on' => now()->addMonthsNoOverflow(12)->setDay(25)->toDateString(),
            'status' => Active::class,
        ];
    }

    public function completed(): static
    {
        return $this->state(['status' => Completed::class, 'completed_at' => now()]);
    }
}
