<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * Closed after delivery: fully paid or past the replacement window.
 */
final class Completed extends OrderStatus
{
    public static string $name = 'completed';
}
