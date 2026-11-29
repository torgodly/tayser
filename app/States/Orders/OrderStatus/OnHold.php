<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

/**
 * Blocked by a change before acceptance (GS5-06): capacity, stock, suspension or the bank.
 */
final class OnHold extends OrderStatus
{
    public static string $name = 'on_hold';
}
