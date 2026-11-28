<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * The invitation was already used or has expired.
 */
final class InvitationUnavailable extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('identity.invitation.unavailable');
    }

    public function field(): string
    {
        return 'token';
    }
}
