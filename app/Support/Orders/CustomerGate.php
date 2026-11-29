<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\PaymentType;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Customer;
use App\States\Customers\Active;
use App\States\Customers\Frozen;
use App\States\Customers\PendingActivation;
use App\States\Customers\Rejected;
use App\States\Customers\Suspended;

/**
 * Who may check out (GS3-06, R6.5, B-3.3): a suspended or frozen customer is refused with the
 * status as the reason, and installments are refused with `three_failures` or `salary_transferred`; an installment checkout needs an active customer, except that a
 * customer under bank review may place it to wait for the activation. Cash needs no activation.
 */
final class CustomerGate
{
    /**
     * Refuses a customer who may not check out; returns whether the checkout must wait for the
     * bank's activation before its orders are placed.
     */
    public static function mustWaitForActivation(Customer $customer, PaymentType $paymentType): bool
    {
        $status = $customer->status;

        if ($status instanceof Suspended || $status instanceof Frozen) {
            throw new OrderRefusal(OrderRefusalReason::CustomerBlocked, ['blocked_reason' => $status->getValue()]);
        }

        $installmentBlock = $customer->installmentBlockReason();

        if ($installmentBlock !== null && $paymentType === PaymentType::Installment) {
            throw new OrderRefusal(OrderRefusalReason::CustomerBlocked, ['blocked_reason' => $installmentBlock]);
        }

        if ($paymentType === PaymentType::Cash || $status instanceof Active) {
            return false;
        }

        return match (true) {
            $status instanceof PendingActivation => true,
            $status instanceof Rejected => throw new OrderRefusal(OrderRefusalReason::ActivationRejected),
            default => throw new OrderRefusal(OrderRefusalReason::ActivationRequired),
        };
    }
}
