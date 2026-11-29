<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Identity\IssueOtpChallenge;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use App\Models\OtpChallenge;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Step 0.1 of the store application (MW-0.4): the owner gives a phone and receives a 6-digit code.
 * A number already linked to a store or staff account is sent to sign in instead («الرقم مسجّل
 * مسبقاً»), unless it is the phone of an application still in progress, which it resumes.
 */
class StartMerchantApplication
{
    use AsAction;

    public function handle(PhoneNumber $phone, string $locale): OtpChallenge
    {
        $inProgress = MerchantApplication::query()->inProgress()->where('owner_phone', $phone->formatE164())->exists();

        if (! $inProgress && User::query()->where('phone', $phone->formatE164())->exists()) {
            throw new OnboardingRefused(OnboardingRefusalReason::PhoneRegistered);
        }

        return IssueOtpChallenge::run($phone, OtpPurpose::MerchantApplication, $locale);
    }
}
