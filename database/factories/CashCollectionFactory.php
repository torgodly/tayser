<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Fulfilment\CashCollectionStatus;
use App\Models\CashCollection;
use App\Models\Driver;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Cash of a delivered cash order still with its driver (MW-4.3 «بانتظار الكاش»). Factory rows
 * post nothing to the ledger; flow tests go through the Fulfilment actions.
 *
 * @extends Factory<CashCollection>
 */
class CashCollectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->cash()->delivered(),
            'merchant_id' => fn (array $attributes): int => Order::query()->findOrFail((int) $attributes['order_id'])->merchant_id,
            'branch_id' => fn (array $attributes): int => Order::query()->findOrFail((int) $attributes['order_id'])->branch_id,
            'driver_id' => fn (array $attributes): int => Driver::factory()->create(['branch_id' => $attributes['branch_id']])->id,
            'expected_amount' => fn (array $attributes): int => Order::query()->findOrFail((int) $attributes['order_id'])->total_amount,
            'status' => CashCollectionStatus::AwaitingCash,
            'collected_at' => now(),
        ];
    }

    public function discrepancy(int $shortAmount = 50_000): static
    {
        return $this->state([
            'status' => CashCollectionStatus::Discrepancy,
            'received_amount' => fn (array $attributes): int => (int) $attributes['expected_amount'] - $shortAmount,
            'difference_amount' => $shortAmount,
            'received_at' => now(),
        ]);
    }
}
