<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * Ready for handover with the pickup code or a driver (MW-3.3); Fulfilment takes it from here.
 */
final class Ready extends OrderStatus
{
    public static string $name = 'ready';
}
