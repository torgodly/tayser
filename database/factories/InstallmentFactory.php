<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\States\Plans\InstallmentStatus\Deducted;
use App\States\Plans\InstallmentStatus\Scheduled;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An installment of 375.00 due next month on a factory plan.
 *
 * @extends Factory<Installment>
 */
class InstallmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'installment_plan_id' => InstallmentPlan::factory(),
            'reference' => fn (): string => 'INS-'.fake()->unique()->numberBetween(10_000, 99_999).'-01',
            'sequence' => 1,
            'due_month' => now()->addMonthNoOverflow()->startOfMonth()->toDateString(),
            'original_due_month' => fn (array $attributes): string => (string) $attributes['due_month'],
            'amount' => 375_000,
            'status' => Scheduled::class,
        ];
    }

    public function deducted(): static
    {
        return $this->state(['status' => Deducted::class, 'attempts' => 1, 'deducted_at' => now()]);
    }
}
