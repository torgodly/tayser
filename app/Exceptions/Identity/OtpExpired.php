<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * The code is past its 5-minute lifetime, used up its attempts, or was replaced: a new one is needed.
 */
final class OtpExpired extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('identity.otp.expired');
    }

    public function field(): string
    {
        return 'code';
    }
}
