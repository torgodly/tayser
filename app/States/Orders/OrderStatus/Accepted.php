<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * Accepted by the merchant (or automatically): stock reserved, capacity held, sale posted.
 */
final class Accepted extends OrderStatus
{
    public static string $name = 'accepted';
}
