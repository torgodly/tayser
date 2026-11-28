<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * The credentials are right but the account is suspended or not yet activated.
 */
final class AccountUnavailable extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('identity.sign_in.unavailable');
    }

    public function field(): string
    {
        return 'phone';
    }
}
