<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\SaveCommercialRegister;
use App\Enums\Organizations\ApplicationStepPage;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Onboarding\CommercialRegisterRequest;
use Illuminate\Http\RedirectResponse;

/**
 * MW-0.4 step 1: saves the register; a register linked to a store shows «السجل مسجّل مسبقاً».
 */
class SaveCommercialRegisterController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(CommercialRegisterRequest $request): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);
        $details = $request->details();

        try {
            SaveCommercialRegister::run($context->applicant, $context->application, $details);
        } catch (OnboardingRefused $refused) {
            $this->expect($refused, OnboardingRefusalReason::CrAlreadyRegistered);

            return $this->refused(ApplicationStepPage::CommercialRegister, $refused->reason->value, ['cr_number' => $details->toArray()['cr_number']]);
        }

        return $this->nextStep(ApplicationStepPage::CommercialRegister);
    }
}
