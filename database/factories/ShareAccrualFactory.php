<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Ledger\SaleType;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\ShareAccrual;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bare accrual row (no journal entries) for read-model tests: the 375.00 installment of
 * ADR 0002 at p = 20%. Real accruals go through AccrueTayserShare, which also posts them.
 *
 * @extends Factory<ShareAccrual>
 */
class ShareAccrualFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'source_type' => 'branch',
            'source_id' => fn (array $attributes): int => Branch::factory()->create(['merchant_id' => $attributes['merchant_id']])->id,
            'sale_type' => SaleType::Installment,
            'base_amount' => 375_000,
            'rate_bps' => 2000,
            'share_amount' => 62_500,
            'accrued_at' => now(),
            'accrued_on' => now()->setTimezone('Africa/Tripoli')->toDateString(),
        ];
    }

    /**
     * The 3,960.00 cash sale of ADR 0002 at p = 20%: a 360.00 share.
     */
    public function cash(): static
    {
        return $this->state(['sale_type' => SaleType::Cash, 'base_amount' => 3_960_000, 'share_amount' => 360_000]);
    }
}
