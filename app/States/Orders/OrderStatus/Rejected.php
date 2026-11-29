<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * Rejected by the merchant with a reason; stock and capacity released (GS5-04).
 */
final class Rejected extends OrderStatus
{
    public static string $name = 'rejected';
}
