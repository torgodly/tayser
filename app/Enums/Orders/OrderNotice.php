<?php

declare(strict_types=1);

namespace App\Enums\Orders;

use App\Enums\Concerns\LabelledInOrders;

/**
 * What merchant staff are told about orders and in-store sales (merchant-web.md §4 notifications).
 */
enum OrderNotice: string
{
    use LabelledInOrders;

    case NewOrder = 'new_order';
    case DeadlineNear = 'deadline_near';
    case AutoRejected = 'auto_rejected';
    case CustomerCancelled = 'customer_cancelled';
    case CustomerContinued = 'customer_continued';
    case OrderOnHold = 'order_on_hold';
    case SaleConfirmed = 'sale_confirmed';
    case SaleRejected = 'sale_rejected';
    case SaleExpired = 'sale_expired';
}
