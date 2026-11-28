<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Activation\ActivationRejectionReason;
use App\Enums\Activation\FieldMatch;
use App\Enums\Activation\MatchField;
use App\Enums\Activation\MatchOutcome;
use App\Models\ActivationRequest;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\User;
use App\States\Activation\Rejected;
use App\States\Activation\Submitted;
use App\States\Activation\UnderReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A matched request for a 2,400.00 salary. Tests that exercise matching submit through
 * SubmitActivationRequest instead.
 *
 * @extends Factory<ActivationRequest>
 */
class ActivationRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $snapshot = [
            'bank_code' => 'BNK', 'name' => 'سالم الورفلي', 'national_id' => '205100001198', 'account_number' => '001200001198',
            'account_type' => 'individual', 'employer' => 'وزارة التعليم', 'sector' => 'public', 'salary_amount' => 2_400_000,
        ];

        return [
            'reference' => fake()->unique()->numerify('KYC-#####'),
            'bank_id' => Bank::factory(),
            'customer_id' => fn (array $attributes) => Customer::factory()->pendingActivation()->state(['bank_id' => $attributes['bank_id']]),
            'submitted_data' => $snapshot,
            'bank_record' => [...$snapshot, 'salary_in_own_name' => true, 'existing_deductions_amount' => 0, 'phone' => null],
            'field_matches' => array_fill_keys(array_column(MatchField::cases(), 'value'), FieldMatch::Match->value),
            'match_outcome' => MatchOutcome::Matched,
            'salary_in_own_name' => true,
            'status' => Submitted::class,
            'due_at' => now()->addHours(ActivationRequest::DECISION_HOURS),
        ];
    }

    public function underReview(User $officer): static
    {
        return $this->state(['status' => UnderReview::class, 'assigned_to_id' => $officer->id, 'assigned_at' => now()]);
    }

    public function rejected(User $officer, ?ActivationRejectionReason $reason = null): static
    {
        return $this->state([
            'status' => Rejected::class,
            'assigned_to_id' => $officer->id,
            'rejection_reason' => $reason ?? ActivationRejectionReason::DataMismatch,
            'decided_by_id' => $officer->id,
            'decided_at' => now(),
        ]);
    }
}
