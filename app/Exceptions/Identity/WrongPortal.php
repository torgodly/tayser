<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * The account belongs to another portal's organization.
 */
final class WrongPortal extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('identity.sign_in.wrong_portal');
    }

    public function field(): string
    {
        return 'phone';
    }
}
