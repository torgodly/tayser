<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\SaveOwnerPassport;
use App\Enums\Organizations\ApplicationStepPage;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Onboarding\OwnerPassportRequest;
use Illuminate\Http\RedirectResponse;

/**
 * MW-0.4 step 3: saves the passport; an expired one shows «الجواز منتهي الصلاحية».
 */
class SaveOwnerPassportController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(OwnerPassportRequest $request): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);
        $details = $request->details();

        try {
            SaveOwnerPassport::run($context->applicant, $context->application, $details);
        } catch (OnboardingRefused $refused) {
            $this->expect($refused, OnboardingRefusalReason::PassportExpired);

            return $this->refused(ApplicationStepPage::OwnerPassport, $refused->reason->value, ['expires_on' => $details->expiresOn]);
        }

        return $this->nextStep(ApplicationStepPage::OwnerPassport);
    }
}
