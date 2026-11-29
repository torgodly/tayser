<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\SaveBusinessDetails;
use App\Enums\Organizations\ApplicationStepPage;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Onboarding\BusinessDetailsRequest;
use Illuminate\Http\RedirectResponse;

/**
 * MW-0.4 step 2: saves the business details.
 */
class SaveBusinessDetailsController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(BusinessDetailsRequest $request): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);
        SaveBusinessDetails::run($context->applicant, $context->application, $request->details());

        return $this->nextStep(ApplicationStepPage::Business);
    }
}
