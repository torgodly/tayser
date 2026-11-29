<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Identity\Portal;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TransferAccount;
use App\Models\User;
use App\Support\Transfers\Iban;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransferAccount>
 */
class TransferAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $iban = Iban::fromBasicAccount('002'.fake()->unique()->numerify('##################'));

        return [
            'merchant_id' => Merchant::factory(),
            'bank_id' => Bank::factory(),
            'iban' => $iban,
            'iban_hash' => Iban::hash($iban),
            'iban_last4' => Iban::lastFour($iban),
            'holder_name' => fn (array $attributes): string => (string) Merchant::query()->whereKey($attributes['merchant_id'])->value('legal_name'),
            'is_active' => false,
        ];
    }

    public function withIban(string $iban): static
    {
        return $this->state(['iban' => $iban, 'iban_hash' => Iban::hash($iban), 'iban_last4' => Iban::lastFour($iban)]);
    }

    /**
     * Confirmed by both sides and receiving the merchant's transfers.
     */
    public function usable(): static
    {
        return $this->state(fn (): array => [
            'is_active' => true,
            'tayser_verified_at' => now()->subMonth(),
            'tayser_verified_by_id' => User::factory()->forPortal(Portal::Admin),
            'bank_confirmed_at' => now()->subMonth(),
            'bank_confirmed_by_id' => User::factory()->forPortal(Portal::Bank),
        ]);
    }

    public function tayserVerified(): static
    {
        return $this->state(fn (): array => ['tayser_verified_at' => now(), 'tayser_verified_by_id' => User::factory()->forPortal(Portal::Admin)]);
    }
}
