<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * Suspending this user would leave the organization without anyone who can manage its staff.
 */
final class LastAdministrator extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('identity.users.last_administrator');
    }

    public function field(): string
    {
        return 'user';
    }
}
