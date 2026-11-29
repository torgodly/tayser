<?php

declare(strict_types=1);

namespace App\States\Billing;

/**
 * Finance could not find the transfer; the owner can add a receipt for another look.
 */
final class NotFound extends PaymentStatus
{
    public static string $name = 'not_found';
}
