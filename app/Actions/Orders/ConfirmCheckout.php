<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Identity\ConsumeOtpChallenge;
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
 * the code's attempts; the code is consumed only when the checkout is placed or set waiting, so a
 * placement refused (e.g. over the limit) leaves it usable within its validity.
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

        VerifyOtpChallenge::run($checkout->otpChallenge, $code, consume: false);

        if (CustomerGate::mustWaitForActivation($customer, $checkout->payment_type)) {
            return $this->waitForActivation($customer, $checkout);
        }

        PlaceCheckoutOrders::run($checkout, consumesCode: true);

        return $checkout->refresh();
    }

    private function waitForActivation(Customer $customer, Checkout $checkout): Checkout
    {
        return DB::transaction(function () use ($customer, $checkout): Checkout {
            $locked = Checkout::query()->with('otpChallenge')->lockForUpdate()->findOrFail($checkout->id);

            if ($locked->status === CheckoutStatus::AwaitingCustomerCode && $locked->otpChallenge !== null) {
                ConsumeOtpChallenge::run($locked->otpChallenge);
                $locked->forceFill(['status' => CheckoutStatus::AwaitingActivation])->save();
                NotifyOrderCustomer::run($customer->phone, OrderMessage::AwaitingActivation);
            }

            return $locked;
        });
    }
}
