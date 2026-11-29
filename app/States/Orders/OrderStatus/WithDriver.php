<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * Out with the store's driver (Fulfilment domain).
 */
final class WithDriver extends OrderStatus
{
    public static string $name = 'with_driver';
}
