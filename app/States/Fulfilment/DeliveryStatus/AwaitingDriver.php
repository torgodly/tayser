<?php

declare(strict_types=1);

namespace App\States\Fulfilment\DeliveryStatus;

/**
 * Waiting for the store to assign a driver.
 */
final class AwaitingDriver extends DeliveryStatus
{
    public static string $name = 'awaiting_driver';
}
