<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Deductions\DiscrepancyKind;
use App\Models\DeductionBatch;
use App\Models\DeductionDiscrepancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An undecided unknown row of a results file.
 *
 * @extends Factory<DeductionDiscrepancy>
 */
class DeductionDiscrepancyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'deduction_batch_id' => DeductionBatch::factory(),
            'row_number' => 2,
            'kind' => DiscrepancyKind::Unknown,
            'reported_reference' => 'INS-00000-01',
            'reported_amount' => 375_000,
        ];
    }
}
