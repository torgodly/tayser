<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\AcceptMerchantAgreement;
use App\Actions\Organizations\PreviewMerchantAgreement;
use App\Enums\Identity\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ApplicantSession;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Auth\OtpCodeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * MW-0.5: after Tayser approves, the owner reads the basic terms and confirms the agreement with an
 * SMS code (no signature, no upload); the store and its branches become active (MW-0.6).
 */
class AgreementController extends Controller
{
    use ResolvesApplicant;

    public function show(Request $request): Response|RedirectResponse
    {
        $context = $this->approvedApplicant($request);

        return Inertia::render('merchant/onboarding/agreement', [
            'application' => $this->applicationProps($context),
            'terms' => PreviewMerchantAgreement::run($context->applicant, $context->application),
            'agreement_read' => ApplicantSession::hasReadAgreement($request->session()),
            'code_sent' => ApplicantSession::hasCode($request->session(), OtpPurpose::MerchantAgreement),
            'resend_in' => ApplicantSession::secondsUntilResend($request->session(), OtpPurpose::MerchantAgreement),
        ]);
    }

    public function store(OtpCodeRequest $request): RedirectResponse
    {
        $context = $this->approvedApplicant($request);
        AcceptMerchantAgreement::run($context->applicant, $context->application, $request->code());

        return redirect()->route('merchant.application.status');
    }
}
