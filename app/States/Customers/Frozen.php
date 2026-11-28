<?php

declare(strict_types=1);

namespace App\States\Customers;

/**
 * Frozen by Tayser risk as a fraud suspect (ADR 0003 §6); the Risk domain owns the actions.
 */
final class Frozen extends CustomerStatus
{
    public static string $name = 'frozen';
}
