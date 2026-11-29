<?php

declare(strict_types=1);

namespace App\Enums\Orders;

use App\Enums\Concerns\LabelledInOrders;

/**
 * Why a merchant rejects an order or a line («لماذا ترفض الطلب؟», MW-3.2), plus the reasons the
 * system records itself: no reply within the window (GS5-05) and a customer suspended by the bank.
 */
enum OrderRejectionReason: string
{
    use LabelledInOrders;

    case OutOfStock = 'out_of_stock';
    case PriceError = 'price_error';
    case CannotFulfil = 'cannot_fulfil';
    case CustomerRequest = 'customer_request';
    case Other = 'other';
    case NoReply = 'no_reply';
    case CustomerSuspended = 'customer_suspended';

    /**
     * Reasons a merchant may pick by hand; the others are recorded by the system.
     *
     * @return list<self>
     */
    public static function merchantChoices(): array
    {
        return [self::OutOfStock, self::PriceError, self::CannotFulfil, self::CustomerRequest, self::Other];
    }

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }
}
