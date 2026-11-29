<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Identity\IssueOtpChallenge;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Locale;
use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\OrderRefusalReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Checkout;
use App\Models\Customer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS3-01): texts a new confirmation code for a checkout still waiting for it, e.g.
 * after the first one expired. The new code replaces the previous one (the 45-second resend wait
 * and the daily SMS quota apply); the cart is checked again when the customer confirms.
 */
class ResendCheckoutCode
{
    use AsAction;

    public function handle(Customer $customer, Checkout $checkout): Checkout
    {
        if ($checkout->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($customer, $checkout): Checkout {
            $locked = Checkout::query()->lockForUpdate()->findOrFail($checkout->id);

            if ($locked->status !== CheckoutStatus::AwaitingCustomerCode) {
                throw new OrderRefusal(OrderRefusalReason::CheckoutNotOpen);
            }

            $locked->otpChallenge()->associate(IssueOtpChallenge::run($customer->phone, OtpPurpose::OrderConfirmation, Locale::Arabic->value));
            $locked->save();

            return $locked;
        });
    }
}
