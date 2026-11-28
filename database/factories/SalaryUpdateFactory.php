<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Customers\SalaryUpdateSource;
use App\Enums\Customers\SalaryUpdateStatus;
use App\Models\Customer;
use App\Models\SalaryUpdate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalaryUpdate>
 */
class SalaryUpdateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory()->active(),
            'source' => SalaryUpdateSource::Customer,
            'status' => SalaryUpdateStatus::Pending,
            'previous_salary_amount' => 2_400_000,
            'new_salary_amount' => 2_600_000,
        ];
    }

    public function fromBankFile(): static
    {
        return $this->state(['source' => SalaryUpdateSource::Bank]);
    }
}
