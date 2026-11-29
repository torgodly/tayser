<?php

declare(strict_types=1);

namespace App\States\Fulfilment\DeliveryStatus;

/**
 * The driver could not deliver; the customer has 24 hours to choose an alternative.
 */
final class Failed extends DeliveryStatus
{
    public static string $name = 'failed';
}
