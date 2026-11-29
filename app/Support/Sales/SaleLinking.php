<?php

declare(strict_types=1);

namespace App\Support\Sales;

use App\Actions\Orders\NotifyOrderCustomer;
use App\Contracts\Customers\CustomerCapacity;
use App\Contracts\Orders\LimitIncreaseOffers;
use App\Data\Sales\SaleSessionCheck;
use App\Enums\Orders\OrderMessage;
use App\Enums\Sales\SaleSessionOutcome;
use App\Models\Customer;
use App\Models\SaleSession;
use App\States\Customers\Active;
use App\States\Customers\PendingActivation;
use App\States\Customers\Registered;
use App\States\Customers\Rejected;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;

/**
 * Checks a customer for an in-store sale and, within their limit, sends the cart to their app
 * with 30 minutes to confirm (MW-1.2). Every other outcome keeps the cart with the seller, with
 * advice (GS4-03); over the limit only the monthly difference is shown, plus whether the store
 * may request a limit increase (the LimitIncrease domain's hook).
 */
final readonly class SaleLinking
{
    public function __construct(
        private SaleCart $cart,
        private CustomerCapacity $capacity,
        private LimitIncreaseOffers $limitIncreases,
    ) {}

    public function check(SaleSession $session, Customer $customer): SaleSessionCheck
    {
        $status = $customer->status;

        if ($status instanceof PendingActivation || $status instanceof Registered) {
            return new SaleSessionCheck(SaleSessionOutcome::PendingActivation);
        }

        if ($status instanceof Rejected) {
            return new SaleSessionCheck(SaleSessionOutcome::CustomerRejected);
        }

        if (! $status instanceof Active || ! $customer->canPurchase()) {
            return new SaleSessionCheck(SaleSessionOutcome::CustomerBlocked);
        }

        $plan = $this->cart->longestPlan($session);
        $available = $this->capacity->available($customer);

        if ($plan->capacityAmount()->isGreaterThan($available)) {
            return new SaleSessionCheck(
                SaleSessionOutcome::OverLimit,
                months: $plan->months,
                difference: $plan->capacityAmount()->minus($available),
                canRequestLimitIncrease: $this->limitIncreases->canRequestFor($session->merchant, $customer),
            );
        }

        return new SaleSessionCheck(SaleSessionOutcome::WithinLimit, $plan->months, $plan->monthly());
    }

    /**
     * Records the outcome on the locked session; within the limit, links the customer and sends
     * them the cart.
     */
    public function apply(SaleSession $session, Customer $customer, SaleSessionCheck $check): SaleSession
    {
        $session->forceFill(['outcome' => $check->outcome, 'customer_phone' => $customer->phone->formatE164()]);

        if (! $check->sentToCustomer()) {
            // Over the limit, the cart stays with the seller but names the customer, so a limit
            // increase can be requested for this sale (MW-1.2 → MW-8.1). A customer waiting for
            // activation is named too: the seller sees who it is, and the cart is sent to them
            // once the bank activates them (SendSalesAwaitingActivation).
            $session->customer()->associate(in_array($check->outcome, [SaleSessionOutcome::OverLimit, SaleSessionOutcome::PendingActivation], true) ? $customer : null);
            $session->save();

            return $session;
        }

        $session->customer()->associate($customer);
        $session->forceFill(['confirm_by' => now()->addMinutes(SaleSession::CONFIRM_MINUTES), 'link_code_hash' => null, 'link_code_expires_at' => null]);
        $session->status->transitionTo(AwaitingCustomer::class);

        NotifyOrderCustomer::run($customer->phone, OrderMessage::SaleLinkRequest, [
            'store' => $session->merchant->displayName(),
            'total' => $check->monthly?->format() ?? '',
        ]);

        return $session;
    }
}
