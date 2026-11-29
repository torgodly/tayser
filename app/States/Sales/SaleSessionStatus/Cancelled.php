<?php

declare(strict_types=1);

namespace App\States\Sales\SaleSessionStatus;

/**
 * The seller cancelled before the customer confirmed; the customer is told.
 */
final class Cancelled extends SaleSessionStatus
{
    public static string $name = 'cancelled';
}
