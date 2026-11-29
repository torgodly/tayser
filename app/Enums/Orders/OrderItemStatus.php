<?php

declare(strict_types=1);

namespace App\Enums\Orders;

use App\Enums\Concerns\LabelledInOrders;

/**
 * An order line waits for the merchant, then is accepted or rejected with a reason (MW-3.2).
 */
enum OrderItemStatus: string
{
    use LabelledInOrders;

    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
}
