<?php

declare(strict_types=1);

namespace App\Enums\Identity;

/**
 * A staff user's lifecycle: invited until the invitation is accepted, then active or suspended.
 */
enum UserStatus: string
{
    case Invited = 'invited';
    case Active = 'active';
    case Suspended = 'suspended';
}
