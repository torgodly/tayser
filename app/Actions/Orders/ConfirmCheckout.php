<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Identity\VerifyOtpChallenge;
use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\OrderMessage;
use App\Enums\Orders\OrderRefusalReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Checkout;
use App\Models\Customer;
use App\Support\Orders\CustomerGate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS3-01): confirms a checkout with the texted code. The orders reach each
 * merchant at once (PlaceCheckoutOrders); a customer still under bank review keeps the checkout
 * waiting, and it is placed as soon as the bank activates them (GS3-06). A wrong code uses one of
 * the code's attempts.
 */
class ConfirmCheckout
{
    use AsAction;

    public function handle(Customer $customer, Checkout $checkout, string $code): Checkout
    {
        if ($checkout->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        if ($checkout->status !== CheckoutStatus::AwaitingCustomerCode || $checkout->otpChallenge === null) {
            throw new OrderRefusal(OrderRefusalReason::CheckoutNotOpen);
        }

        VerifyOtpChallenge::run($checkout->otpChallenge, $code);

        if (CustomerGate::mustWaitForActivation($customer, $checkout->payment_type)) {
            return $this->waitForActivation($customer, $checkout);
        }

        PlaceCheckoutOrders::run($checkout);

        return $checkout->refresh();
    }

    private function waitForActivation(Customer $customer, Checkout $checkout): Checkout
    {
        return DB::transaction(function () use ($customer, $checkout): Checkout {
            $updated = Checkout::query()->whereKey($checkout->id)->where('status', CheckoutStatus::AwaitingCustomerCode)
                ->update(['status' => CheckoutStatus::AwaitingActivation]);

            if ($updated === 1) {
                NotifyOrderCustomer::run($customer->phone, OrderMessage::AwaitingActivation);
            }

            return $checkout->refresh();
        });
    }
}
