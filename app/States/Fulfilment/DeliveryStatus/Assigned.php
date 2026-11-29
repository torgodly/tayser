<?php

declare(strict_types=1);

namespace App\States\Fulfilment\DeliveryStatus;

/**
 * A driver was chosen and texted the order; not yet left the branch.
 */
final class Assigned extends DeliveryStatus
{
    public static string $name = 'assigned';
}
