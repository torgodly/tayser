<?php

declare(strict_types=1);

namespace App\States\Transfers;

/**
 * Confirmed by the owner; Tayser operations check the holder against the commercial register (A-3.3).
 */
final class TayserReview extends AccountChangeStatus
{
    public static string $name = 'tayser_review';
}
