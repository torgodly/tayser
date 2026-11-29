<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\ReadOwnerPassport;
use App\Enums\Organizations\ApplicationStepPage;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Onboarding\ApplicationDocumentRequest;
use Illuminate\Http\RedirectResponse;

/**
 * MW-0.4 step 3: reads the passport page and its machine-readable zone.
 */
class ScanOwnerPassportController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(ApplicationDocumentRequest $request): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);

        return $this->read(ApplicationStepPage::OwnerPassport, fn (): array => (array) ReadOwnerPassport::run($context->applicant, $context->application, $request->document()));
    }
}
