<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\Installment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A first attempt on a factory installment, without a result yet.
 *
 * @extends Factory<DeductionAttempt>
 */
class DeductionAttemptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'installment_id' => Installment::factory(),
            'deduction_batch_id' => DeductionBatch::factory(),
            'attempt_no' => 1,
            'amount' => 375_000,
        ];
    }
}
