<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

use App\Enums\Concerns\LabelledInFulfilment;

/**
 * What the customer picks within 24 hours of a failed delivery (MW-1.4, MW-4.2): a second
 * attempt (at a time they choose or the store sets), or collecting the order at the branch.
 */
enum DeliveryAlternative: string
{
    use LabelledInFulfilment;

    case SecondAttempt = 'second_attempt';
    case BranchPickup = 'branch_pickup';
}
