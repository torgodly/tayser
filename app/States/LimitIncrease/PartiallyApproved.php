<?php

declare(strict_types=1);

namespace App\States\LimitIncrease;

/**
 * The bank approved less than requested (B-4.3 «قبول جزئي»).
 */
final class PartiallyApproved extends LimitIncreaseStatus
{
    public static string $name = 'partially_approved';
}
