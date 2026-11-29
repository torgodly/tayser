<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Identity\VerifyPhoneCode;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Step 0.2 (MW-0.4): the code proves the phone. The applicant resumes the application of that
 * phone from any device (draft, under review, missing items, rejected or awaiting the agreement),
 * or starts a new draft kept 30 days. The caller keeps the verified phone in the session.
 */
class VerifyApplicantPhone
{
    use AsAction;

    public function handle(PhoneNumber $phone, string $code, string $locale): MerchantApplication
    {
        VerifyPhoneCode::run($phone, OtpPurpose::MerchantApplication, $code);

        $existing = MerchantApplication::query()->inProgress()->where('owner_phone', $phone->formatE164())->first();

        if ($existing !== null) {
            return $existing;
        }

        if (User::query()->where('phone', $phone->formatE164())->exists()) {
            throw new OnboardingRefused(OnboardingRefusalReason::PhoneRegistered);
        }

        try {
            $draft = new MerchantApplication(['owner_phone' => $phone->formatE164(), 'locale' => $locale]);
            $draft->forceFill(['expires_at' => now()->addDays(MerchantApplication::DRAFT_LIFETIME_DAYS)])->save();

            return $draft->refresh();
        } catch (UniqueConstraintViolationException) {
            return MerchantApplication::query()->inProgress()->where('owner_phone', $phone->formatE164())->firstOrFail();
        }
    }
}
