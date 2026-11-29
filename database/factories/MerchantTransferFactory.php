<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Bank;
use App\Models\Merchant;
use App\Models\MerchantTransfer;
use App\States\Transfers\MerchantTransferStatus\Scheduled;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A ready transfer for last month with no installments.
 *
 * @extends Factory<MerchantTransfer>
 */
class MerchantTransferFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_id' => Bank::factory(),
            'merchant_id' => Merchant::factory(),
            'month' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
            'scheduled_on' => now()->startOfMonth()->toDateString(),
            'status' => Scheduled::class,
        ];
    }
}
