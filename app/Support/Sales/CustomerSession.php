<?php

declare(strict_types=1);

namespace App\Support\Sales;

use App\Enums\Orders\OrderRefusalReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Customer;
use App\Models\SaleSession;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * The customer's side of an in-store sale: only the linked customer may act on it, and only while
 * it waits for them within its 30 minutes.
 */
final class CustomerSession
{
    /**
     * The session locked for the transaction, checked to be waiting for this customer.
     */
    public static function lockFor(Customer $customer, SaleSession $session): SaleSession
    {
        $locked = SaleSession::query()->with(['branch', 'merchant', 'seller', 'customer'])->lockForUpdate()->findOrFail($session->id);

        if ($locked->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        if (! $locked->status instanceof AwaitingCustomer || $locked->confirm_by === null || $locked->confirm_by->isPast()) {
            throw new OrderRefusal(OrderRefusalReason::SessionNotOpen);
        }

        return $locked;
    }
}
