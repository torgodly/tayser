<?php

declare(strict_types=1);

namespace App\States\LimitIncrease;

/**
 * Nobody answered in time: the customer within 48 hours, or the bank within 48 hours of consent.
 */
final class Expired extends LimitIncreaseStatus
{
    public static string $name = 'expired';
}
