<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Branch;
use App\Models\SaleSession;
use App\Models\User;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;
use App\States\Sales\SaleSessionStatus\Confirmed;
use App\States\Sales\SaleSessionStatus\Expired;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An in-store cart at a branch with no lines; flows build real ones with StartSaleSession.
 *
 * @extends Factory<SaleSession>
 */
class SaleSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'merchant_id' => fn (array $attributes): int => Branch::query()->findOrFail((int) $attributes['branch_id'])->merchant_id,
            'seller_id' => User::factory(),
            'cart' => [],
        ];
    }

    public function awaitingCustomer(): static
    {
        return $this->state(['status' => AwaitingCustomer::class, 'confirm_by' => now()->addMinutes(SaleSession::CONFIRM_MINUTES)]);
    }

    public function confirmed(): static
    {
        return $this->state(['status' => Confirmed::class, 'closed_at' => now()]);
    }

    public function expired(): static
    {
        return $this->state(['status' => Expired::class, 'closed_at' => now()]);
    }
}
