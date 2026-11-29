<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * Waiting for the merchant to accept or reject within the response window (MW-3.0 «جديدة»).
 */
final class NewOrder extends OrderStatus
{
    public static string $name = 'new';
}
