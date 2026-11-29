<?php

declare(strict_types=1);

namespace App\States\Sales\SaleSessionStatus;

/**
 * The customer declined in their app; the seller may edit the cart.
 */
final class RejectedByCustomer extends SaleSessionStatus
{
    public static string $name = 'rejected_by_customer';
}
