<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * Cancelled by the customer before acceptance or after a partial acceptance.
 */
final class CancelledByCustomer extends OrderStatus
{
    public static string $name = 'cancelled_by_customer';
}
