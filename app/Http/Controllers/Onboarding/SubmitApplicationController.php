<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\SubmitMerchantApplication;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Organizations\ApplicationConsent;
use App\Enums\Organizations\ApplicationStepPage;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ApplicantSession;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Onboarding\SubmitApplicationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * MW-0.4 step 8.2 «الموافقات والتأكيد»: the review sends the owner a code, then the independent
 * consents and that code submit the application to Tayser (also after missing items, GS1-04).
 */
class SubmitApplicationController extends Controller
{
    use ResolvesApplicant;

    public function show(Request $request): Response|RedirectResponse
    {
        $context = $this->applicant($request, editable: true);

        if (! $context->application->isReadyToSubmit() || ! ApplicantSession::hasCode($request->session(), OtpPurpose::MerchantApplicationSubmit)) {
            return redirect()->route('merchant.application.step', ApplicationStepPage::Review);
        }

        return Inertia::render('merchant/onboarding/confirm', [
            'application' => $this->applicationProps($context),
            'consents' => array_map(fn (ApplicationConsent $consent): string => $consent->value, ApplicationConsent::cases()),
            'resend_in' => ApplicantSession::secondsUntilResend($request->session(), OtpPurpose::MerchantApplicationSubmit),
        ]);
    }

    public function store(SubmitApplicationRequest $request): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);
        SubmitMerchantApplication::run($context->applicant, $context->application, $request->consents(), $request->code());

        return redirect()->route('merchant.application.status');
    }
}
