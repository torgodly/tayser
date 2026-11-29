<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Identity\IssueOtpChallenge;
use App\Data\Orders\CheckoutCart;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Locale;
use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Models\Checkout;
use App\Models\Customer;
use App\Support\Orders\CartReview;
use App\Support\Orders\CustomerGate;
use App\Support\Orders\OrderCapacity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS3-01): checks out a cart across merchants. The customer's standing, the
 * catalog (visibility, way of paying, price and stock, GS3-04/05), the plan per store and the
 * monthly capacity (R1.4) are checked now, and a confirmation code is texted. Nothing is reserved
 * until the customer confirms. A customer under bank review may check out on installments; the
 * orders then wait for the activation (GS3-06).
 */
class StartCheckout
{
    use AsAction;

    public function __construct(private readonly CartReview $review, private readonly OrderCapacity $capacity) {}

    public function handle(Customer $customer, CheckoutCart $cart): Checkout
    {
        Validator::make(['delivery_address' => $cart->deliveryAddress], [
            'delivery_address' => [$cart->fulfilment === FulfilmentMethod::Delivery ? 'required' : 'nullable', 'string', 'min:5', 'max:500'],
        ])->validate();

        $waits = CustomerGate::mustWaitForActivation($customer, $cart->paymentType);
        $planned = $this->review->review($cart);

        if (! $waits && $cart->paymentType === PaymentType::Installment) {
            $this->capacity->ensureAffordable($customer, $planned);
        }

        return DB::transaction(function () use ($customer, $cart): Checkout {
            $customer->checkouts()->where('status', CheckoutStatus::AwaitingCustomerCode)
                ->update(['status' => CheckoutStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => 'replaced']);

            $checkout = new Checkout([
                'payment_type' => $cart->paymentType,
                'fulfilment' => $cart->fulfilment,
                'delivery_address' => $cart->fulfilment === FulfilmentMethod::Delivery ? $cart->deliveryAddress : null,
                'cart' => $cart->toStored(),
                'status' => CheckoutStatus::AwaitingCustomerCode,
            ]);
            $checkout->customer()->associate($customer);
            $checkout->otpChallenge()->associate(IssueOtpChallenge::run($customer->phone, OtpPurpose::OrderConfirmation, Locale::Arabic->value));
            $checkout->save();

            return $checkout;
        });
    }
}
