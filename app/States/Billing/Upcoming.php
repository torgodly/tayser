<?php

declare(strict_types=1);

namespace App\States\Billing;

/**
 * The month is still running; the amounts are a projection of what was collected so far.
 */
final class Upcoming extends InvoiceStatus
{
    public static string $name = 'upcoming';
}
