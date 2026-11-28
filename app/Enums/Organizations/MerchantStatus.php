<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * A merchant's lifecycle. Phase 1 replaces this with guarded state classes on the same column.
 */
enum MerchantStatus: string
{
    case PendingActivation = 'pending_activation';
    case Active = 'active';
    case Suspended = 'suspended';
}
