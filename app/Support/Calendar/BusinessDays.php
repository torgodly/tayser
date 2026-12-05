<?php

declare(strict_types=1);

namespace App\Support\Calendar;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Business days in Tripoli: every day but the Libyan weekend (Friday and Saturday). A deadline of n business days
 * keeps the clock time and lands n working days later in Tripoli; it is stored UTC.
 */
final class BusinessDays
{
    public const string TIMEZONE = 'Africa/Tripoli';

    public static function after(CarbonInterface $from, int $days): CarbonImmutable
    {
        $due = CarbonImmutable::instance($from)->setTimezone(self::TIMEZONE);
        $added = 0;

        while ($added < $days) {
            $due = $due->addDay();

            if (self::isWorkingDay($due)) {
                $added++;
            }
        }

        return $due->utc();
    }

    public static function isWorkingDay(CarbonInterface $day): bool
    {
        $local = CarbonImmutable::instance($day)->setTimezone(self::TIMEZONE);

        return ! $local->isFriday() && ! $local->isSaturday();
    }
}
