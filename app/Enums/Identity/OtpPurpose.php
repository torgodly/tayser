<?php

declare(strict_types=1);

namespace App\Enums\Identity;

/**
 * Why a one-time code was sent; a code only verifies for its own purpose.
 */
enum OtpPurpose: string
{
    case NewDeviceSignIn = 'new_device_sign_in';
    case PasswordReset = 'password_reset';
}
