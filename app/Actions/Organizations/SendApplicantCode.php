<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Identity\IssueOtpChallenge;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use App\Models\OtpChallenge;
use App\States\Organizations\Approved;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Texts the owner the 6-digit code that confirms a complete application (MW-0.4 step 8.2) or the
 * merchant agreement after approval (MW-0.5).
 */
class SendApplicantCode
{
    use AsAction;

    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, OtpPurpose $purpose): OtpChallenge
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);

        $allowed = match ($purpose) {
            OtpPurpose::MerchantApplicationSubmit => $application->status->isEditable() && $application->isReadyToSubmit(),
            OtpPurpose::MerchantAgreement => $application->status instanceof Approved,
            default => throw new InvalidArgumentException('Not an application code.'),
        };

        if (! $allowed) {
            throw new OnboardingRefused(OnboardingRefusalReason::WrongStep);
        }

        return IssueOtpChallenge::run(new PhoneNumber($application->owner_phone), $purpose, $application->locale);
    }
}
