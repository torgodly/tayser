<?php

declare(strict_types=1);

namespace App\States\Billing;

/**
 * Issued on the 1st of the next month and posted to both books; waiting for payment.
 */
final class Issued extends InvoiceStatus
{
    public static string $name = 'issued';
}
