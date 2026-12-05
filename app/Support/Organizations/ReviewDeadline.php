<?php

declare(strict_types=1);

namespace App\Support\Organizations;

use App\Support\Calendar\BusinessDays;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * When Tayser owes the applicant an answer (MW-0.4 «نراجع طلبك خلال يومَي عمل»): two business days
 * after submission in Tripoli time, skipping the Libyan weekend (Friday and Saturday). Stored UTC.
 */
final class ReviewDeadline
{
    public const int BUSINESS_DAYS = 2;

    public const string TIMEZONE = BusinessDays::TIMEZONE;

    public static function after(CarbonInterface $submittedAt): CarbonImmutable
    {
        return BusinessDays::after($submittedAt, self::BUSINESS_DAYS);
    }
}
