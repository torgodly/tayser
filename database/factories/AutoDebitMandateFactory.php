<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Billing\AutoDebitMandateStatus;
use App\Enums\Identity\MerchantRole;
use App\Models\AutoDebitMandate;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active auto-debit mandate given by the store's owner.
 *
 * @extends Factory<AutoDebitMandate>
 */
class AutoDebitMandateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'bank_id' => Bank::factory(),
            'status' => AutoDebitMandateStatus::Active,
            'enabled_by_id' => fn (array $attributes): int => User::factory()->withRole(MerchantRole::Owner, Merchant::query()->whereKey($attributes['merchant_id'])->firstOrFail())->create()->id,
            'enabled_at' => now(),
        ];
    }

    public function stopped(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AutoDebitMandateStatus::Stopped, 'stopped_at' => now(), 'stopped_by_id' => $attributes['enabled_by_id'],
        ]);
    }
}
