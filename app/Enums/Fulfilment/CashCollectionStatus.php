<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

use App\Enums\Concerns\LabelledInFulfilment;

/**
 * The cash of a delivered cash order (MW-4.3): with the driver, received by the branch in full,
 * or received with a difference recorded against the driver.
 */
enum CashCollectionStatus: string
{
    use LabelledInFulfilment;

    case AwaitingCash = 'awaiting_cash';
    case Received = 'received';
    case Discrepancy = 'discrepancy';
}
