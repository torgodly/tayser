<?php

declare(strict_types=1);

namespace App\States\Sales\SaleSessionStatus;

/**
 * The seller is building the cart or linking a customer.
 */
final class Cart extends SaleSessionStatus
{
    public static string $name = 'cart';
}
