<?php

declare(strict_types=1);

namespace App\Support\Identity;

use App\Exceptions\Identity\SmsQuotaExceeded;
use Illuminate\Support\Facades\RateLimiter;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * At most 10 one-time codes per phone number per day, whatever the purpose or requester, so the
 * reset and sign-in forms cannot be used to flood a number with texts. Unknown numbers spend
 * the same quota, so the limit never reveals whether a number has an account.
 */
final class SmsQuota
{
    public const int DAILY_LIMIT = 10;

    private const int DAY_SECONDS = 86_400;

    public static function consume(PhoneNumber $phone): void
    {
        $key = 'sms-daily:'.$phone->formatE164();

        if (RateLimiter::tooManyAttempts($key, self::DAILY_LIMIT)) {
            throw new SmsQuotaExceeded;
        }

        RateLimiter::hit($key, self::DAY_SECONDS);
    }
}
