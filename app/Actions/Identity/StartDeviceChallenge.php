<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\OtpPurpose;
use App\Exceptions\Identity\OtpResendTooSoon;
use App\Models\OtpChallenge;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Sends the new-device sign-in code; a second password submit within 45 seconds reuses the
 * code already sent instead of failing.
 */
class StartDeviceChallenge
{
    use AsAction;

    public function handle(User $user): OtpChallenge
    {
        try {
            return IssueOtpChallenge::run($user->phone, OtpPurpose::NewDeviceSignIn, $user->preferredLocale());
        } catch (OtpResendTooSoon $tooSoon) {
            return OtpChallenge::query()
                ->open()
                ->where('phone', $user->phone->formatE164())
                ->where('purpose', OtpPurpose::NewDeviceSignIn)
                ->latest('id')
                ->first() ?? throw $tooSoon;
        }
    }
}
