<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Customers\CustomerSuspensionReason;
use App\Models\Bank;
use App\Models\BankCustomerRecord;
use App\Models\Customer;
use App\States\Customers\Active;
use App\States\Customers\Frozen;
use App\States\Customers\PendingActivation;
use App\States\Customers\Registered;
use App\States\Customers\Rejected;
use App\States\Customers\Suspended;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nationalId = fake()->unique()->numerify('1###########');

        return [
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('+21892#######'),
            'national_id' => $nationalId,
            'national_id_hash' => Customer::hashNationalId($nationalId),
            'status' => Registered::class,
        ];
    }

    public function withNationalId(string $nationalId): static
    {
        return $this->state(['national_id' => $nationalId, 'national_id_hash' => Customer::hashNationalId($nationalId)]);
    }

    public function pendingActivation(?Bank $bank = null): static
    {
        return $this->state(fn (): array => [
            'status' => PendingActivation::class,
            'bank_id' => $bank ?? Bank::factory(),
            'employer' => 'وزارة التعليم',
            'declared_salary_amount' => 2_400_000,
            'account_number' => fake()->numerify('0012########'),
        ]);
    }

    /**
     * Activated by the bank: salary 2,400.00, nothing else deducted, 33% → 792.00 a month.
     */
    public function active(?Bank $bank = null, int $salaryAmount = 2_400_000, int $existingDeductionsAmount = 0): static
    {
        $limit = max(0, intdiv($salaryAmount * 3300, 10_000) - $existingDeductionsAmount);

        return $this->state(fn (): array => [
            'status' => Active::class,
            'bank_id' => $bank ?? Bank::factory(),
            'employer' => 'وزارة الصحة',
            'declared_salary_amount' => $salaryAmount,
            'bank_salary_amount' => $salaryAmount,
            'existing_deductions_amount' => $existingDeductionsAmount,
            'available_amount' => $limit,
            'account_number' => fake()->numerify('0012########'),
            'activated_at' => now(),
        ]);
    }

    public function rejected(?Bank $bank = null): static
    {
        return $this->pendingActivation($bank)->state(['status' => Rejected::class]);
    }

    public function suspended(?Bank $bank = null): static
    {
        return $this->active($bank)->state([
            'status' => Suspended::class,
            'suspension_reason' => CustomerSuspensionReason::AccountHold,
            'suspended_at' => now(),
        ]);
    }

    public function frozen(?Bank $bank = null): static
    {
        return $this->active($bank)->state(['status' => Frozen::class, 'status_before_freeze' => 'active']);
    }

    /**
     * Gives the customer a matching record in their bank's file once created.
     *
     * @param  array<string, mixed>  $overrides
     */
    public function onBankFile(array $overrides = []): static
    {
        return $this->afterCreating(function (Customer $customer) use ($overrides): void {
            if ($customer->bank_id !== null) {
                BankCustomerRecord::factory()->matching($customer)->create($overrides);
            }
        });
    }
}
