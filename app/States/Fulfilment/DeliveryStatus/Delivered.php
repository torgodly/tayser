<?php

declare(strict_types=1);

namespace App\States\Fulfilment\DeliveryStatus;

/**
 * Handed over with the customer's code.
 */
final class Delivered extends DeliveryStatus
{
    public static string $name = 'delivered';
}
