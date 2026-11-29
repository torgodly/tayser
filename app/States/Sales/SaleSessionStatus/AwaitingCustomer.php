<?php

declare(strict_types=1);

namespace App\States\Sales\SaleSessionStatus;

/**
 * Sent to the customer's app; they have 30 minutes to pick a plan and confirm.
 */
final class AwaitingCustomer extends SaleSessionStatus
{
    public static string $name = 'awaiting_customer';
}
