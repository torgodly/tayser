<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Models\Checkout;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An empty installment checkout waiting for the customer's code; flows build real ones with
 * StartCheckout.
 *
 * @extends Factory<Checkout>
 */
class CheckoutFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory()->active(),
            'payment_type' => PaymentType::Installment,
            'fulfilment' => FulfilmentMethod::Pickup,
            'cart' => ['lines' => [], 'plans' => []],
            'status' => CheckoutStatus::AwaitingCustomerCode,
        ];
    }

    public function placed(): static
    {
        return $this->state(['status' => CheckoutStatus::Placed, 'placed_at' => now()]);
    }

    public function awaitingActivation(): static
    {
        return $this->state(['status' => CheckoutStatus::AwaitingActivation]);
    }
}
