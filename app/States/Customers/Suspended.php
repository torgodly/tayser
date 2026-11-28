<?php

declare(strict_types=1);

namespace App\States\Customers;

/**
 * Suspended by the bank with a reason (GS11-03): no new purchases; existing installments continue.
 */
final class Suspended extends CustomerStatus
{
    public static string $name = 'suspended';
}
