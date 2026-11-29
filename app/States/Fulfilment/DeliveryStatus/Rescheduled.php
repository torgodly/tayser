<?php

declare(strict_types=1);

namespace App\States\Fulfilment\DeliveryStatus;

/**
 * A second attempt was opened after this failed one.
 */
final class Rescheduled extends DeliveryStatus
{
    public static string $name = 'rescheduled';
}
