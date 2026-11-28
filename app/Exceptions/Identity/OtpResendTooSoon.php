<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * A new code can only be sent 45 seconds after the previous one.
 */
final class OtpResendTooSoon extends DomainRefusal
{
    public function __construct(public readonly int $secondsLeft)
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return trans_choice('identity.otp.resend_too_soon', $this->secondsLeft, ['seconds' => $this->secondsLeft]);
    }

    public function field(): string
    {
        return 'code';
    }
}
