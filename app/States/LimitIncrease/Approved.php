<?php

declare(strict_types=1);

namespace App\States\LimitIncrease;

/**
 * The bank approved the whole requested increase (B-4.3 «قبول كامل»).
 */
final class Approved extends LimitIncreaseStatus
{
    public static string $name = 'approved';
}
