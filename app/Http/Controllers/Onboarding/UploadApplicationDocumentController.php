<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\UploadApplicationDocument;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Onboarding\ApplicationDocumentRequest;
use Illuminate\Http\RedirectResponse;

/**
 * MW-0.4 step 5 and MW-0.6 «نواقص»: uploads one document; a failed upload changes nothing.
 */
class UploadApplicationDocumentController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(ApplicationDocumentRequest $request, ApplicationDocumentType $type): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);
        UploadApplicationDocument::run($context->applicant, $context->application, $type, $request->document());

        return back()->with('status', 'document_uploaded');
    }
}
