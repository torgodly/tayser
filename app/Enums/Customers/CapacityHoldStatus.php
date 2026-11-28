<?php

declare(strict_types=1);

namespace App\Enums\Customers;

/**
 * Whether a hold still takes part of the customer's monthly capacity (docs/domain.md §8.3).
 */
enum CapacityHoldStatus: string
{
    case Held = 'held';
    case Released = 'released';
}
