<?php

declare(strict_types=1);

namespace App\Enums\Identity;

/**
 * Account security events that the organization's administrators are notified about.
 */
enum SecurityEvent: string
{
    case NewDeviceSignIn = 'new_device_sign_in';
    case AccountLocked = 'account_locked';
    case PasswordReset = 'password_reset';
}
