<?php

declare(strict_types=1);

namespace App\Enums\Identity;

/**
 * How a reset code was asked for: from the forgot-password form (reuses a code still open) or
 * from the resend button (a new code, 45 seconds after the last).
 */
enum ResetCodeRequest: string
{
    case Form = 'form';
    case Resend = 'resend';
}
