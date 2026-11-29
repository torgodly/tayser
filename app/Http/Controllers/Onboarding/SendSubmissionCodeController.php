<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Enums\Identity\OtpPurpose;
use App\Enums\Organizations\ApplicationStepPage;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ApplicantSession;
use App\Http\Onboarding\ResolvesApplicant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * MW-0.4 step 8 «متابعة إلى الموافقات والتأكيد» and 8.2 «إعادة الإرسال»: texts the owner the code that
 * submits a complete application (also after missing items), then shows the consents.
 */
class SendSubmissionCodeController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(Request $request): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);

        if (! $context->application->isReadyToSubmit()) {
            return redirect()->route('merchant.application.step', ApplicationStepPage::of($context->application->resumeStep()));
        }

        $resent = ApplicantSession::hasCode($request->session(), OtpPurpose::MerchantApplicationSubmit);
        $this->issueCode($request, $context, OtpPurpose::MerchantApplicationSubmit);

        return redirect()->route('merchant.application.confirm')->with('status', $resent ? 'code_resent' : null);
    }
}
