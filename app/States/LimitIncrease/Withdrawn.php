<?php

declare(strict_types=1);

namespace App\States\LimitIncrease;

/**
 * The merchant withdrew the request before the customer answered (MW-8.2 «مسحوب»).
 */
final class Withdrawn extends LimitIncreaseStatus
{
    public static string $name = 'withdrawn';
}
