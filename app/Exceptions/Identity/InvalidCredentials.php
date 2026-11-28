<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * The phone number or password is wrong; says how many attempts remain before the lock.
 */
final class InvalidCredentials extends DomainRefusal
{
    public function __construct(public readonly int $remainingAttempts)
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return trans_choice('identity.sign_in.invalid', $this->remainingAttempts, ['attempts' => $this->remainingAttempts, 'minutes' => 15]);
    }

    public function field(): string
    {
        return 'phone';
    }
}
