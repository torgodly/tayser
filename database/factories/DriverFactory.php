<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Fulfilment\DriverStatus;
use App\Models\Branch;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active driver of a branch with a unique Libyan mobile number (MW-4.4 «فرج ك.»).
 *
 * @extends Factory<Driver>
 */
class DriverFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'merchant_id' => fn (array $attributes): int => Branch::query()->findOrFail((int) $attributes['branch_id'])->merchant_id,
            'name' => fake()->randomElement(['فرج الككلي', 'علي بن عمران', 'مراد الزنتاني', 'حمزة الفيتوري']),
            'phone' => '+21891'.fake()->unique()->numerify('#######'),
            'vehicle' => fake()->randomElement(['هيونداي أكسنت', 'كيا بيكانتو', 'دراجة نارية', null]),
            'status' => DriverStatus::Active,
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => DriverStatus::Suspended, 'suspended_at' => now()]);
    }
}
