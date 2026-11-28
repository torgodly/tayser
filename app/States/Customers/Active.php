<?php

declare(strict_types=1);

namespace App\States\Customers;

/**
 * Activated by the bank with a monthly capacity; can buy in installments.
 */
final class Active extends CustomerStatus
{
    public static string $name = 'active';
}
