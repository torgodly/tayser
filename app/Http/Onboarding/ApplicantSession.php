<?php

declare(strict_types=1);

namespace App\Http\Onboarding;

use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Identity\OtpPurpose;
use App\Models\MerchantApplication;
use App\Support\Phone\LibyanPhone;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Session\Session;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * The public store applicant in the session (ADR 0006 §3, ADR 0005 HTTP-mode exception): the phone
 * waiting for its code (step 0.2), then the verified phone that owns one application. Verification
 * lasts two hours of the browser session; after that the applicant proves the phone again.
 */
final class ApplicantSession
{
    private const string PENDING = 'onboarding.pending_phone';

    private const string VERIFIED = 'onboarding.applicant';

    private const string CODES = 'onboarding.codes';

    private const string AGREEMENT_READ = 'onboarding.agreement_read';

    private const int VERIFIED_FOR_SECONDS = 2 * 60 * 60;

    public static function startPending(Session $session, PhoneNumber $phone): void
    {
        $session->put(self::PENDING, $phone->formatE164());
    }

    public static function pendingPhone(Session $session): ?PhoneNumber
    {
        $phone = $session->get(self::PENDING);

        return is_string($phone) ? LibyanPhone::parse($phone) : null;
    }

    public static function verify(Session $session, MerchantApplication $application): void
    {
        $session->forget(self::PENDING);
        $session->migrate(true);
        $session->put(self::VERIFIED, [
            'phone' => $application->owner_phone,
            'application' => $application->public_id,
            'verified_at' => now()->getTimestamp(),
        ]);
    }

    public static function applicant(Session $session): ?VerifiedApplicant
    {
        $state = $session->get(self::VERIFIED);

        if (! is_array($state) || ! is_string($state['phone'] ?? null) || ! is_int($state['verified_at'] ?? null)) {
            return null;
        }

        if (now()->getTimestamp() - $state['verified_at'] > self::VERIFIED_FOR_SECONDS) {
            self::forget($session);

            return null;
        }

        $phone = LibyanPhone::parse($state['phone']);

        return $phone === null ? null : new VerifiedApplicant($phone);
    }

    /**
     * The verified applicant and the application of that phone, the latest one (ADR 0006 §2: one
     * in progress per phone; an activated one is shown as history).
     */
    public static function current(Session $session): ?ApplicantContext
    {
        $applicant = self::applicant($session);
        $application = $applicant === null ? null : MerchantApplication::query()
            ->where('owner_phone', $applicant->phone->formatE164())
            ->latest('id')
            ->first();

        return $applicant === null || $application === null ? null : new ApplicantContext($applicant, $application);
    }

    /**
     * Remembers when a new code of this purpose may be requested (45 s after the last one).
     */
    public static function codeSent(Session $session, OtpPurpose $purpose, CarbonInterface $resendAt): void
    {
        $session->put(self::CODES.'.'.$purpose->value, $resendAt->getTimestamp());
    }

    public static function hasCode(Session $session, OtpPurpose $purpose): bool
    {
        return $session->has(self::CODES.'.'.$purpose->value);
    }

    public static function secondsUntilResend(Session $session, OtpPurpose $purpose): int
    {
        $resendAt = $session->get(self::CODES.'.'.$purpose->value);

        return is_int($resendAt) ? max(0, $resendAt - now()->getTimestamp()) : 0;
    }

    /**
     * The owner opened the merchant agreement (MW-0.5): only then may they tick «قرأت الاتفاقية» and ask for the code.
     */
    public static function agreementRead(Session $session): void
    {
        $session->put(self::AGREEMENT_READ, true);
    }

    public static function hasReadAgreement(Session $session): bool
    {
        return $session->get(self::AGREEMENT_READ) === true;
    }

    public static function forget(Session $session): void
    {
        $session->forget([self::PENDING, self::VERIFIED, self::CODES, self::AGREEMENT_READ]);
    }
}
