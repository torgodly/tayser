<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\AcceptMerchantAgreement;
use App\Actions\Organizations\PreviewMerchantAgreement;
use App\Enums\Identity\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ApplicantContext;
use App\Http\Onboarding\ApplicantSession;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Auth\OtpCodeRequest;
use App\States\Organizations\Approved;
use Illuminate\Http\Exceptions\HttpResponseException;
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
        $context = $this->approved($request);

        return Inertia::render('merchant/onboarding/agreement', [
            'application' => $this->applicationProps($context),
            'terms' => PreviewMerchantAgreement::run($context->applicant, $context->application),
            'code_sent' => ApplicantSession::hasCode($request->session(), OtpPurpose::MerchantAgreement),
            'resend_in' => ApplicantSession::secondsUntilResend($request->session(), OtpPurpose::MerchantAgreement),
        ]);
    }

    public function store(OtpCodeRequest $request): RedirectResponse
    {
        $context = $this->approved($request);
        AcceptMerchantAgreement::run($context->applicant, $context->application, $request->code());

        return redirect()->route('merchant.application.status');
    }

    /**
     * The verified applicant of an approved application; any other state goes to the landing page.
     */
    private function approved(Request $request): ApplicantContext
    {
        $context = $this->applicant($request);

        if (! $context->application->status instanceof Approved) {
            throw new HttpResponseException(redirect()->route('merchant.application'));
        }

        return $context;
    }
}
