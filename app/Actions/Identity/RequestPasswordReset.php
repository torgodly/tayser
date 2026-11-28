<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\OtpPurpose;
use App\Enums\Identity\Portal;
use App\Exceptions\Identity\OtpResendTooSoon;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Support\Phone\LibyanPhone;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Texts a reset code to an active staff member of the portal. Unknown, inactive or other-portal
 * numbers get no code and no error, so the form never reveals which numbers exist.
 */
class RequestPasswordReset
{
    use AsAction;

    public function handle(Portal $portal, string $phone): ?OtpChallenge
    {
        $number = LibyanPhone::parse($phone);
        $user = $number === null ? null : User::query()->where('phone', $number->formatE164())->first();

        if ($user === null || ! $user->isActive() || $user->portal() !== $portal) {
            return null;
        }

        try {
            return IssueOtpChallenge::run($user->phone, OtpPurpose::PasswordReset, $user->preferredLocale());
        } catch (OtpResendTooSoon) {
            // A code sent under 45 seconds ago is still valid; answering differently would reveal the account.
            return null;
        }
    }
}
