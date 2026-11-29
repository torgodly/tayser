<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Enums\Identity\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ApplicantSession;
use App\Http\Onboarding\ResolvesApplicant;
use App\States\Organizations\Approved;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * MW-0.5 «تأكيد بالرمز»: texts the owner the code that accepts the merchant agreement.
 */
class SendAgreementCodeController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(Request $request): RedirectResponse
    {
        $context = $this->applicant($request);

        if (! $context->application->status instanceof Approved) {
            return redirect()->route('merchant.application');
        }

        // The owner must open the agreement before confirming it (QA MW0-5).
        if (! ApplicantSession::hasReadAgreement($request->session())) {
            return back()->withErrors(['agreement' => __('organizations.onboarding.agreement_unread')]);
        }

        $resent = ApplicantSession::hasCode($request->session(), OtpPurpose::MerchantAgreement);
        $this->issueCode($request, $context, OtpPurpose::MerchantAgreement);

        return redirect()->route('merchant.application.agreement')->with('status', $resent ? 'code_resent' : null);
    }
}
