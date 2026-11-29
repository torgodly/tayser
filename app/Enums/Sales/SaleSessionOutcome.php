<?php

declare(strict_types=1);

namespace App\Enums\Sales;

use App\Enums\Concerns\LabelledInOrders;

/**
 * The result of linking a customer to an in-store sale, each with advice for the seller
 * (GS4-03, MW-1.2 edge states). Only `within_limit` sends the cart to the customer's app.
 */
enum SaleSessionOutcome: string
{
    use LabelledInOrders;

    case WithinLimit = 'within_limit';
    case NotRegistered = 'not_registered';
    case PendingActivation = 'pending_activation';
    case CustomerRejected = 'customer_rejected';
    case CustomerBlocked = 'customer_blocked';
    case OverLimit = 'over_limit';
    case RejectedByCustomer = 'rejected_by_customer';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /**
     * What the seller should do next, e.g. «اقترح مدة أطول أو منتجاً أرخص».
     */
    public function advice(?string $locale = null): string
    {
        return (string) __("orders.sale_advice.{$this->value}", [], $locale);
    }
}
