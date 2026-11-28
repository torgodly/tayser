<?php

declare(strict_types=1);

namespace App\States\Customers;

/**
 * Signed up in the app; can browse but not buy in installments yet.
 */
final class Registered extends CustomerStatus
{
    public static string $name = 'registered';
}
