<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

use App\Enums\Concerns\LabelledInFulfilment;

/**
 * A driver of the store (MW-4.4): active drivers can be assigned; suspended ones cannot.
 */
enum DriverStatus: string
{
    use LabelledInFulfilment;

    case Active = 'active';
    case Suspended = 'suspended';
}
