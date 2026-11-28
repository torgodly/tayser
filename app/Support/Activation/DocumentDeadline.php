<?php

declare(strict_types=1);

namespace App\Support\Activation;

use Carbon\CarbonImmutable;

/**
 * Document deadlines are counted in calendar days in Tripoli time (ADR 0001 §8) and stored in UTC.
 */
final class DocumentDeadline
{
    public static function daysFromNow(int $days): CarbonImmutable
    {
        return CarbonImmutable::now((string) config('app.display_timezone'))->addDays($days)->utc();
    }
}
