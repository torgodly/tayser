<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\OtpPurpose;
use App\Exceptions\Identity\AccountLocked;
use App\Exceptions\Identity\OtpExpired;
use App\Exceptions\Identity\OtpInvalid;
use App\Models\OtpChallenge;
use App\Models\User;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Checks a sign-in or reset code sent to a user's phone. Every wrong, expired or used-up code
 * also counts against the account lockout, so codes cannot be guessed across many challenges.
 * A locked account cannot verify sign-in codes, but it can verify a **reset** code: the lock
 * screen promises «غيّر كلمة المرور الآن», and the reset that follows clears the lock (ADR 0005
 * §2 amendment). A reset code still allows only 3 attempts and each new one costs an SMS.
 */
class VerifyAccountCode
{
    use AsAction;

    public function handle(User $user, OtpChallenge $challenge, string $code): OtpChallenge
    {
        if (! $challenge->phone->equals($user->phone)) {
            throw new InvalidArgumentException('The challenge was not sent to this user.');
        }

        $reset = $challenge->purpose === OtpPurpose::PasswordReset;

        if (! $reset && $user->isLocked(now())) {
            throw new AccountLocked(max(1, (int) ceil(now()->diffInSeconds($user->locked_until, false) / 60)));
        }

        try {
            return VerifyOtpChallenge::run($challenge, $code);
        } catch (OtpInvalid|OtpExpired $refusal) {
            $lockedNow = RecordSignInFailure::run($user);

            throw $lockedNow && ! $reset ? new AccountLocked(RecordSignInFailure::LOCK_MINUTES) : $refusal;
        }
    }
}
