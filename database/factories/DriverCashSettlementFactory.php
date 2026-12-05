<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Fulfilment\CashSettlementMethod;
use App\Models\CashCollection;
use App\Models\DriverCashSettlement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A settled cash difference, handed over by the driver.
 *
 * @extends Factory<DriverCashSettlement>
 */
class DriverCashSettlementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cash_collection_id' => CashCollection::factory()->discrepancy(),
            'driver_id' => fn (array $attributes): int => (int) CashCollection::query()->findOrFail((int) $attributes['cash_collection_id'])->driver_id,
            'amount' => fn (array $attributes): int => (int) CashCollection::query()->findOrFail((int) $attributes['cash_collection_id'])->differenceAmount(),
            'method' => CashSettlementMethod::HandedOver,
            'settled_by_id' => User::factory(),
        ];
    }
}
