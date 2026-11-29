<?php

declare(strict_types=1);

namespace App\Enums\Orders;

use App\Enums\Concerns\LabelledInOrders;

/**
 * One step on the order timeline (MW-3.1, A-5.1).
 */
enum OrderEventType: string
{
    use LabelledInOrders;

    case Placed = 'placed';
    case Accepted = 'accepted';
    case AutoAccepted = 'auto_accepted';
    case PartiallyAccepted = 'partially_accepted';
    case CustomerContinued = 'customer_continued';
    case Rejected = 'rejected';
    case AutoRejected = 'auto_rejected';
    case CancelledByCustomer = 'cancelled_by_customer';
    case PutOnHold = 'put_on_hold';
    case Resumed = 'resumed';
    case TransferredToBranch = 'transferred_to_branch';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case DeadlineReminded = 'deadline_reminded';
    case Delivered = 'delivered';
}
