<?php

declare(strict_types=1);

namespace App\States\Fulfilment\DeliveryStatus;

/**
 * Back at the branch for the customer to collect (after two failures, or by choice).
 */
final class Returned extends DeliveryStatus
{
    public static string $name = 'returned';
}
