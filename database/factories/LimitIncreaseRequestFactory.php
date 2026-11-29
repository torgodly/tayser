<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LimitIncrease\LimitIncreaseReason;
use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Enums\LimitIncrease\LimitIncreaseStage;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\Models\Merchant;
use App\Models\User;
use App\States\LimitIncrease\Approved;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\AwaitingBankManager;
use App\States\LimitIncrease\AwaitingCustomer;
use App\States\LimitIncrease\Expired;
use App\States\LimitIncrease\Rejected;
use App\States\LimitIncrease\Withdrawn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A request for +750.00 a month (B-4.1) waiting for an active customer's consent, made by an owner
 * of the store. Tests of the flow drive the actions; these states build list and policy fixtures.
 *
 * @extends Factory<LimitIncreaseRequest>
 */
class LimitIncreaseRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => fake()->unique()->numerify('LR-2026-####'),
            'merchant_id' => Merchant::factory(),
            'bank_id' => Bank::factory(),
            'customer_id' => fn (array $attributes) => Customer::factory()->active()->state(['bank_id' => $attributes['bank_id']]),
            'requested_by_id' => fn (array $attributes) => User::factory()->memberOf(Merchant::query()->whereKey($attributes['merchant_id'])->firstOrFail()),
            'requested_amount' => 750_000,
            'reason' => LimitIncreaseReason::InstallmentAboveAvailable,
            'status' => AwaitingCustomer::class,
            'customer_deadline_at' => now()->addHours(LimitIncreaseRequest::CUSTOMER_HOURS),
        ];
    }

    public function atBank(): static
    {
        return $this->state(fn (): array => [
            'status' => AtBank::class,
            'customer_responded_at' => now(),
            'bank_deadline_at' => now()->addHours(LimitIncreaseRequest::BANK_HOURS),
        ]);
    }

    public function awaitingBankManager(User $officer): static
    {
        return $this->atBank()->state([
            'status' => AwaitingBankManager::class,
            'recommended_by_id' => $officer->id,
            'recommended_amount' => 750_000,
            'recommended_at' => now(),
        ]);
    }

    public function approved(User $decider): static
    {
        return $this->atBank()->state([
            'status' => Approved::class,
            'approved_amount' => 750_000,
            'previous_ratio_bps' => 3300,
            'approved_ratio_bps' => 5800,
            'decided_by_id' => $decider->id,
            'decided_at' => now(),
            'closed_at' => now(),
        ]);
    }

    public function rejected(User $decider): static
    {
        return $this->atBank()->state([
            'status' => Rejected::class,
            'rejection_reason' => LimitIncreaseRejectionReason::HighDeductionRatio,
            'decided_by_id' => $decider->id,
            'decided_at' => now(),
            'closed_at' => now(),
            'next_allowed_at' => now()->addDays(LimitIncreaseRequest::RETRY_AFTER_DAYS),
        ]);
    }

    public function expiredWithCustomer(): static
    {
        return $this->state(['status' => Expired::class, 'expired_stage' => LimitIncreaseStage::Customer, 'closed_at' => now()]);
    }

    public function withdrawn(): static
    {
        return $this->state(['status' => Withdrawn::class, 'closed_at' => now()]);
    }
}
