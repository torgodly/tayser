<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * The daily number of codes for this phone number is used up.
 */
final class SmsQuotaExceeded extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('identity.otp.daily_limit');
    }

    public function field(): string
    {
        return 'code';
    }
}
