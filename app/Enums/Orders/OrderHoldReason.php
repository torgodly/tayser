<?php

declare(strict_types=1);

namespace App\Enums\Orders;

use App\Enums\Concerns\LabelledInOrders;

/**
 * What changed before acceptance and blocks it (GS5-06, MW-3.4). Only an unreachable bank pauses
 * the response deadline; the other holds keep counting towards the auto-reject.
 */
enum OrderHoldReason: string
{
    use LabelledInOrders;

    case CapacityChanged = 'capacity_changed';
    case OutOfStock = 'out_of_stock';
    case CustomerSuspended = 'customer_suspended';
    case BankUnreachable = 'bank_unreachable';
    case NotOnSale = 'not_on_sale';
    case StoreSuspended = 'store_suspended';
    case InstallmentSellingSuspended = 'installment_selling_suspended';

    public function pausesDeadline(): bool
    {
        return $this === self::BankUnreachable;
    }

    /**
     * The explanation shown to the merchant and texted to the customer.
     */
    public function explanation(?string $locale = null): string
    {
        return (string) __("orders.hold_explanations.{$this->value}", [], $locale);
    }
}
