<?php

declare(strict_types=1);

namespace App\Enums\Orders;

use App\Enums\Concerns\LabelledInOrders;

/**
 * Why a merchant rejects an order or a line («لماذا ترفض الطلب؟», MW-3.2 4148:57669), plus the reasons
 * the system records itself: no reply within the window (GS5-05) and a customer suspended by the bank.
 * Price error, cannot fulfil and customer request are no longer offered (Figma's list replaced them)
 * but stay readable on past orders.
 */
enum OrderRejectionReason: string
{
    use LabelledInOrders;

    case OutOfStock = 'out_of_stock';
    case NoDeliveryArea = 'no_delivery_area';
    case Defective = 'defective';
    case PriceError = 'price_error';
    case CannotFulfil = 'cannot_fulfil';
    case CustomerRequest = 'customer_request';
    case Other = 'other';
    case NoReply = 'no_reply';
    case CustomerSuspended = 'customer_suspended';

    /**
     * Reasons a merchant may pick by hand, in Figma's order; the others are recorded by the system or
     * kept for past orders.
     *
     * @return list<self>
     */
    public static function merchantChoices(): array
    {
        return [self::OutOfStock, self::NoDeliveryArea, self::Defective, self::Other];
    }

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }
}
