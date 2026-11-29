<?php

declare(strict_types=1);

namespace App\States\Billing;

/**
 * Its due date passed with an amount still unpaid; the owner was reminded (GS8-04).
 */
final class Overdue extends InvoiceStatus
{
    public static string $name = 'overdue';
}
