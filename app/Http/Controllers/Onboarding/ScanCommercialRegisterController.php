<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\ReadCommercialRegister;
use App\Enums\Organizations\ApplicationStepPage;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Onboarding\ApplicationDocumentRequest;
use Illuminate\Http\RedirectResponse;

/**
 * MW-0.4 step 1: reads the register photo; the proposals come back to the step («مُلئت تلقائياً»).
 */
class ScanCommercialRegisterController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(ApplicationDocumentRequest $request): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);

        return $this->read(ApplicationStepPage::CommercialRegister, fn (): array => (array) ReadCommercialRegister::run($context->applicant, $context->application, $request->document()));
    }
}
