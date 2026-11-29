<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * Handed over with the customer's code; the installment plan starts (Fulfilment, Plans).
 */
final class Delivered extends OrderStatus
{
    public static string $name = 'delivered';
}
