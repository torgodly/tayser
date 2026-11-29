<?php

declare(strict_types=1);

namespace App\States\Billing;

/**
 * Finance found the money (or recorded it); it counts once applied to the merchant's invoices.
 */
final class Verified extends PaymentStatus
{
    public static string $name = 'verified';
}
