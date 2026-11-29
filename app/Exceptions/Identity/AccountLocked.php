<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * Too many failed sign-ins: the account is locked for a while (ADR 0003 §5).
 */
final class AccountLocked extends DomainRefusal
{
    public function __construct(public readonly int $minutesLeft)
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return trans_choice('identity.sign_in.locked', $this->minutesLeft, ['minutes' => $this->minutesLeft]);
    }

    public function field(): string
    {
        return 'phone';
    }

    public function status(): string
    {
        return 'account_locked';
    }
}
