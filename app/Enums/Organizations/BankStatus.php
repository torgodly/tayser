<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * Whether a partner bank is live on the platform.
 */
enum BankStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
