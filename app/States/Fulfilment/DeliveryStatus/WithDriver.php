<?php

declare(strict_types=1);

namespace App\States\Fulfilment\DeliveryStatus;

/**
 * Out with the driver on the way to the customer.
 */
final class WithDriver extends DeliveryStatus
{
    public static string $name = 'with_driver';
}
