<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * No reply within the response window: rejected by the system (GS5-05).
 */
final class AutoRejected extends OrderStatus
{
    public static string $name = 'auto_rejected';
}
