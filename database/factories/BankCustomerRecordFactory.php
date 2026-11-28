<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Customers\BankAccountType;
use App\Models\Bank;
use App\Models\BankCustomerRecord;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankCustomerRecord>
 */
class BankCustomerRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_id' => Bank::factory(),
            'national_id_hash' => Customer::hashNationalId(fake()->unique()->numerify('2###########')),
            'name' => fake()->name(),
            'account_number' => fake()->numerify('0012########'),
            'account_type' => BankAccountType::Individual,
            'salary_in_own_name' => true,
            'employer' => 'وزارة التعليم',
            'salary_amount' => 2_400_000,
            'existing_deductions_amount' => 0,
            'phone' => null,
            'synced_at' => now(),
        ];
    }

    /**
     * The bank's record of this customer, agreeing with what they registered and declared.
     */
    public function matching(Customer $customer): static
    {
        return $this->state(fn (): array => [
            'bank_id' => $customer->bank_id,
            'national_id_hash' => $customer->national_id_hash,
            'name' => $customer->name,
            'account_number' => $customer->account_number ?? fake()->numerify('0012########'),
            'employer' => $customer->employer,
            'salary_amount' => $customer->bank_salary_amount ?? $customer->declared_salary_amount ?? 2_400_000,
            'phone' => $customer->phone->formatE164(),
        ]);
    }

    public function joint(bool $salaryInOwnName = true): static
    {
        return $this->state(['account_type' => BankAccountType::Joint, 'salary_in_own_name' => $salaryInOwnName]);
    }
}
