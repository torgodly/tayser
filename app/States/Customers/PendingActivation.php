<?php

declare(strict_types=1);

namespace App\States\Customers;

/**
 * Sent an activation request; the bank is reviewing it.
 */
final class PendingActivation extends CustomerStatus
{
    public static string $name = 'pending_activation';
}
