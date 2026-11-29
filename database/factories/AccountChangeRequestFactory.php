<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AccountChangeRequest;
use App\Models\Merchant;
use App\Models\TransferAccount;
use App\States\Transfers\BankConfirming;
use App\States\Transfers\PendingOtp;
use App\States\Transfers\TayserReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountChangeRequest>
 */
class AccountChangeRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'transfer_account_id' => fn (array $attributes): int => TransferAccount::factory()->create(['merchant_id' => $attributes['merchant_id']])->id,
            'bank_id' => fn (array $attributes): int => TransferAccount::query()->whereKey($attributes['transfer_account_id'])->value('bank_id'),
            'status' => PendingOtp::class,
        ];
    }

    /**
     * Confirmed by the owner and waiting for Tayser's ownership check (A-3.3).
     */
    public function atTayser(): static
    {
        return $this->state(['status' => TayserReview::class, 'owner_confirmed_at' => now()]);
    }

    /**
     * Verified by Tayser and waiting for the bank's beneficiary confirmation (B-6.2).
     */
    public function atBank(): static
    {
        return $this->state(['status' => BankConfirming::class, 'owner_confirmed_at' => now()])
            ->afterCreating(fn (AccountChangeRequest $request) => $request->account->forceFill(['tayser_verified_at' => now()])->save());
    }
}
