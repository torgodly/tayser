<?php

declare(strict_types=1);

namespace App\States\Customers;

/**
 * The bank rejected the activation; the customer may correct their data and apply again.
 */
final class Rejected extends CustomerStatus
{
    public static string $name = 'rejected';
}
