<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Data\Identity\ResetCodeDispatch;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Identity\Portal;
use App\Enums\Identity\ResetCodeRequest;
use App\Exceptions\Identity\OtpResendTooSoon;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Support\Identity\SmsQuota;
use App\Support\Phone\LibyanPhone;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Texts a reset code to an active staff member of the portal. The form reuses a code that is
 * still open (no new text, nothing voided); the resend button sends a new one after 45 seconds.
 * Numbers without an account follow the same clock, quota and answers through a cached
 * stand-in, so nothing reveals which numbers exist.
 */
class RequestPasswordReset
{
    use AsAction;

    public function handle(Portal $portal, string $phone, ResetCodeRequest $request): ResetCodeDispatch
    {
        $number = LibyanPhone::parse($phone) ?? throw new InvalidArgumentException('Validate the phone number first.');
        $user = User::query()->where('phone', $number->formatE164())->first();
        $eligible = $user !== null && $user->isActive() && $user->portal() === $portal;
        $open = $eligible ? $this->openChallenge($number) : null;
        $resendAt = $eligible ? $open?->resend_available_at->toImmutable() : $this->standIn($number);

        if ($request === ResetCodeRequest::Form && $resendAt !== null) {
            return new ResetCodeDispatch($open, $resendAt);
        }

        if ($resendAt !== null && $resendAt->isFuture()) {
            throw new OtpResendTooSoon((int) ceil(now()->diffInSeconds($resendAt)));
        }

        if (! $eligible) {
            return new ResetCodeDispatch(null, $this->startStandIn($number));
        }

        $challenge = IssueOtpChallenge::run($user->phone, OtpPurpose::PasswordReset, $user->preferredLocale(), replacePrevious: false);

        return new ResetCodeDispatch($challenge, $challenge->resend_available_at->toImmutable());
    }

    private function openChallenge(PhoneNumber $number): ?OtpChallenge
    {
        return OtpChallenge::query()
            ->open()
            ->where('phone', $number->formatE164())
            ->where('purpose', OtpPurpose::PasswordReset)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
    }

    /**
     * The resend time of a pretend code still "open" for a number without an account.
     */
    private function standIn(PhoneNumber $number): ?CarbonImmutable
    {
        $resendAt = Cache::get($this->standInKey($number));

        return is_int($resendAt) ? CarbonImmutable::createFromTimestamp($resendAt) : null;
    }

    private function startStandIn(PhoneNumber $number): CarbonImmutable
    {
        SmsQuota::consume($number);
        $resendAt = now()->addSeconds(OtpChallenge::RESEND_AFTER_SECONDS)->toImmutable();
        Cache::put($this->standInKey($number), $resendAt->getTimestamp(), now()->addSeconds(OtpChallenge::TTL_SECONDS));

        return $resendAt;
    }

    private function standInKey(PhoneNumber $number): string
    {
        return 'password-reset-stand-in:'.$number->formatE164();
    }
}
