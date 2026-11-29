<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\SaveSalesSettings;
use App\Enums\Organizations\ApplicationStepPage;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Onboarding\SalesSettingsRequest;
use Illuminate\Http\RedirectResponse;

/**
 * MW-0.4 step 7: saves the sales settings.
 */
class SaveSalesSettingsController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(SalesSettingsRequest $request): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);
        SaveSalesSettings::run($context->applicant, $context->application, $request->settings());

        return $this->nextStep(ApplicationStepPage::SalesSettings);
    }
}
