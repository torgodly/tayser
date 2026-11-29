<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\PickupCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An unused handover code (default 4821, the A-5.1 example) of a ready order; `code()` sets
 * another one with its hash.
 *
 * @extends Factory<PickupCode>
 */
class PickupCodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->ready(),
            'merchant_id' => fn (array $attributes): int => Order::query()->findOrFail((int) $attributes['order_id'])->merchant_id,
            'code' => '4821',
            'code_hash' => fn (array $attributes): string => PickupCode::hashFor((int) $attributes['merchant_id'], (string) $attributes['code']),
            'issued_at' => now(),
        ];
    }

    public function code(string $code): static
    {
        return $this->state(['code' => $code]);
    }

    public function locked(): static
    {
        return $this->state(['attempts' => PickupCode::MAX_ATTEMPTS, 'locked_until' => now()->addMinutes(PickupCode::LOCK_MINUTES)]);
    }
}
