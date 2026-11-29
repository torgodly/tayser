<?php

declare(strict_types=1);

namespace App\Enums\Orders;

use App\Enums\Concerns\LabelledInOrders;

/**
 * A checkout waits for the customer's code, then for the bank's activation when the customer is
 * not active yet (GS3-06); it ends placed (orders created) or cancelled.
 */
enum CheckoutStatus: string
{
    use LabelledInOrders;

    case AwaitingCustomerCode = 'awaiting_customer_code';
    case AwaitingActivation = 'awaiting_activation';
    case Placed = 'placed';
    case Cancelled = 'cancelled';
}
