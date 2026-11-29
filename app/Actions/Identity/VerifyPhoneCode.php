<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\OtpPurpose;
use App\Exceptions\Identity\OtpExpired;
use App\Models\OtpChallenge;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Checks the code last texted to a phone for one purpose (an application submission, the merchant
 * agreement, an account change) and consumes it. Run it outside any business transaction, so a
 * wrong attempt is counted even when the step then fails.
 */
class VerifyPhoneCode
{
    use AsAction;

    public function handle(PhoneNumber $phone, OtpPurpose $purpose, string $code): OtpChallenge
    {
        $challenge = OtpChallenge::query()
            ->where('phone', $phone->formatE164())
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->whereNull('invalidated_at')
            ->latest('id')
            ->first();

        return VerifyOtpChallenge::run($challenge ?? throw new OtpExpired, $code);
    }
}
