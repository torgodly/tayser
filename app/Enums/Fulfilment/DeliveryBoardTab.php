<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

use App\Enums\Concerns\LabelledInFulfilment;

/**
 * The delivery board's KPI cards, which double as filters (MW-4.0): ready at the branch for
 * pickup with the customer's code, waiting for a driver, assigned, out with a driver, failed and
 * waiting for the customer or a reschedule, and cash still with a driver.
 */
enum DeliveryBoardTab: string
{
    use LabelledInFulfilment;

    case InBranch = 'in_branch';
    case AwaitingDriver = 'awaiting_driver';
    case Assigned = 'assigned';
    case WithDriver = 'with_driver';
    case Failed = 'failed';
    case AwaitingCash = 'awaiting_cash';
}
