<?php

declare(strict_types=1);

namespace App\States\Billing;

/**
 * Its payments cover the whole amount.
 */
final class Paid extends InvoiceStatus
{
    public static string $name = 'paid';
}
