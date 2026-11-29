<?php

declare(strict_types=1);

namespace App\States\Sales\SaleSessionStatus;

/**
 * Not confirmed within 30 minutes; nothing was reserved.
 */
final class Expired extends SaleSessionStatus
{
    public static string $name = 'expired';
}
