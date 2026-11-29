<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Billing\PaymentMethod;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\States\Billing\NotFound;
use App\States\Billing\PendingVerification;
use App\States\Billing\Verified;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bare payment row (no ledger entries or allocations) for queue and policy tests: a 6,000.00 bank
 * transfer reported by the owner and waiting for verification. Real payments go through the actions.
 *
 * @extends Factory<MerchantPayment>
 */
class MerchantPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'amount' => 6_000_000,
            'method' => PaymentMethod::Transfer,
            'reference' => fn (): string => 'JMH-TR-'.fake()->unique()->numberBetween(10_000, 99_999),
            'paid_on' => now()->toDateString(),
            'status' => PendingVerification::class,
            'verify_by' => now()->addDay(),
        ];
    }

    /**
     * Received without an invoice number and verified, waiting to be matched (GS8-05).
     */
    public function unapplied(): static
    {
        return $this->state(['status' => Verified::class, 'verified_at' => now(), 'verify_by' => null]);
    }

    public function notFound(): static
    {
        return $this->state(['status' => NotFound::class, 'not_found_at' => now(), 'not_found_note' => 'لم يظهر في كشف الحساب']);
    }

    public function overdueForVerification(): static
    {
        return $this->state(['verify_by' => now()->subHour()]);
    }
}
