<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * Some lines rejected: the customer continues with the rest or cancels within 24 hours (GS5-03).
 */
final class PartiallyRejected extends OrderStatus
{
    public static string $name = 'partially_rejected';
}
