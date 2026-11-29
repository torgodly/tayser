<?php

declare(strict_types=1);

namespace App\States\LimitIncrease;

/**
 * The bank rejected the request; a new one for the customer waits 30 days (GS4-07).
 */
final class Rejected extends LimitIncreaseStatus
{
    public static string $name = 'rejected';
}
