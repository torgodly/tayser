<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * The handover failed (Fulfilment domain); the customer picks an alternative.
 */
final class DeliveryFailed extends OrderStatus
{
    public static string $name = 'delivery_failed';
}
