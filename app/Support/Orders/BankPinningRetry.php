<?php

declare(strict_types=1);

namespace App\Support\Orders;

use Carbon\CarbonImmutable;

/**
 * The schedule of the automatic retry of an unreachable bank (`orders:retry-bank-pinning`, every five minutes, on the
 * scheduler's five-minute marks): MW-3.4 «المحاولة التالية · خلال 5 دقائق».
 */
final class BankPinningRetry
{
    public const int EVERY_MINUTES = 5;

    public static function nextRunAt(): CarbonImmutable
    {
        $now = CarbonImmutable::now()->startOfMinute();

        return $now->addMinutes(self::EVERY_MINUTES - ($now->minute % self::EVERY_MINUTES));
    }
}
