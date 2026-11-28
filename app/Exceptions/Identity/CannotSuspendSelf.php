<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * A user cannot suspend their own account.
 */
final class CannotSuspendSelf extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('identity.users.cannot_suspend_self');
    }

    public function field(): string
    {
        return 'user';
    }
}
