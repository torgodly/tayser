<?php

declare(strict_types=1);

namespace App\Support\Organizations;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * When Tayser owes the applicant an answer (MW-0.4 «نراجع طلبك خلال يومَي عمل»): two business days
 * after submission in Tripoli time, skipping the Libyan weekend (Friday and Saturday). Stored UTC.
 */
final class ReviewDeadline
{
    public const int BUSINESS_DAYS = 2;

    public const string TIMEZONE = 'Africa/Tripoli';

    public static function after(CarbonInterface $submittedAt): CarbonImmutable
    {
        $due = CarbonImmutable::instance($submittedAt)->setTimezone(self::TIMEZONE);
        $added = 0;

        while ($added < self::BUSINESS_DAYS) {
            $due = $due->addDay();

            if (! $due->isFriday() && ! $due->isSaturday()) {
                $added++;
            }
        }

        return $due->utc();
    }
}
