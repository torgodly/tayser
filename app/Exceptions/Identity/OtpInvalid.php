<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * The code is wrong; says how many attempts remain.
 */
final class OtpInvalid extends DomainRefusal
{
    public function __construct(public readonly int $remainingAttempts)
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return trans_choice('identity.otp.invalid', $this->remainingAttempts, ['attempts' => $this->remainingAttempts]);
    }

    public function field(): string
    {
        return 'code';
    }
}
