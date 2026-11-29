<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ShareAccrual;
use App\Models\ShareAccrualReversal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bare reversal mark. Real reversals go through ReverseShareAccrual, which also reverses the
 * accrual's journal entries.
 *
 * @extends Factory<ShareAccrualReversal>
 */
class ShareAccrualReversalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'share_accrual_id' => ShareAccrual::factory(),
            'reason' => 'أعاد المصرف التحويل',
            'reversed_by_id' => null,
            'reversed_at' => now(),
        ];
    }
}
