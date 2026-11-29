<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MerchantPayment;
use App\Models\MerchantPaymentAllocation;
use App\Models\TayserInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bare allocation row; real allocations come from PaymentAllocator.
 *
 * @extends Factory<MerchantPaymentAllocation>
 */
class MerchantPaymentAllocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_payment_id' => MerchantPayment::factory(),
            'tayser_invoice_id' => TayserInvoice::factory(),
            'amount' => 1_000_000,
        ];
    }
}
