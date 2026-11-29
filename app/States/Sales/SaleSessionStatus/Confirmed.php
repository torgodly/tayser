<?php

declare(strict_types=1);

namespace App\States\Sales\SaleSessionStatus;

/**
 * The customer confirmed with their code; the in-store order exists.
 */
final class Confirmed extends SaleSessionStatus
{
    public static string $name = 'confirmed';
}
