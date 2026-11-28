<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * Whether a branch accepts new orders by hand or automatically.
 */
enum BranchAcceptanceMode: string
{
    case Manual = 'manual';
    case Auto = 'auto';
}
