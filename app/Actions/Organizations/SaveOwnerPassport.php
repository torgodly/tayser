<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\OwnerPassportDetails;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Organizations\ApplicationStep;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use App\Support\Organizations\ApplicationProgress;
use App\Support\Organizations\LockedApplication;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Step 3 (MW-0.4): saves the owner's passport, encrypted. An expired passport stops the application
 * until a valid one is given («لا يمكن المتابعة حتى يُرفع جواز ساري»): it is still kept as the step's
 * draft first, so the form shows what was entered, but the step stays incomplete (an expired
 * passport never completes it) and the refusal follows.
 */
class SaveOwnerPassport
{
    use AsAction;

    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, OwnerPassportDetails $passport): MerchantApplication
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        $passport->validate();
        $expired = ! CarbonImmutable::parse($passport->expiresOn, 'Africa/Tripoli')->isAfter(now('Africa/Tripoli')->startOfDay());

        $saved = DB::transaction(function () use ($application, $passport, $expired): MerchantApplication {
            $locked = LockedApplication::editable($application);
            $locked->forceFill(['passport' => $passport->toArray(), 'owner_name' => $passport->toArray()['full_name']]);

            return ApplicationProgress::save($locked, $expired ? null : ApplicationStep::OwnerPassport);
        });

        if ($expired) {
            throw new OnboardingRefused(OnboardingRefusalReason::PassportExpired);
        }

        return $saved;
    }
}
