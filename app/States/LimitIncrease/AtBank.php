<?php

declare(strict_types=1);

namespace App\States\LimitIncrease;

/**
 * The customer consented; the bank has 48 hours to decide (B-4.0 «جديد»).
 */
final class AtBank extends LimitIncreaseStatus
{
    public static string $name = 'at_bank';
}
