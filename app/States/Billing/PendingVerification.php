<?php

declare(strict_types=1);

namespace App\States\Billing;

/**
 * Reported by the owner; finance looks for the money within one business day.
 */
final class PendingVerification extends PaymentStatus
{
    public static string $name = 'pending_verification';
}
