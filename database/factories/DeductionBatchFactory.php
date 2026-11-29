<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Deductions\DeductionMethod;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\States\Deductions\Draft;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A draft first-attempt batch for this month at a manual bank.
 *
 * @extends Factory<DeductionBatch>
 */
class DeductionBatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_id' => Bank::factory(),
            'reference' => fn (): string => 'DED-'.now()->format('Y-m').'-A-'.fake()->unique()->bothify('??##'),
            'month' => now()->startOfMonth()->toDateString(),
            'attempt_no' => 1,
            'method' => DeductionMethod::File,
            'status' => Draft::class,
        ];
    }
}
