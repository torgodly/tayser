<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * The merchant is preparing the order («قيد التجهيز»).
 */
final class Preparing extends OrderStatus
{
    public static string $name = 'preparing';
}
