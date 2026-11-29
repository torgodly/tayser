<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\VerifyApplicantPhone;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ApplicantSession;
use App\Http\Requests\Auth\OtpCodeRequest;
use App\Support\Phone\LibyanPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * MW-0.4 step 0.2: the 6-digit code proves the phone (5 minutes, resend after 45 s, 3 attempts),
 * then the applicant resumes the application of that phone from any device.
 */
class ApplicantCodeController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $phone = ApplicantSession::pendingPhone($request->session());

        if ($phone === null) {
            return redirect()->route('merchant.apply');
        }

        return Inertia::render('merchant/onboarding/code', [
            'phone' => LibyanPhone::maskCodeTarget($phone),
            'resend_in' => ApplicantSession::secondsUntilResend($request->session(), OtpPurpose::MerchantApplication),
        ]);
    }

    public function store(OtpCodeRequest $request): RedirectResponse
    {
        $phone = ApplicantSession::pendingPhone($request->session());

        if ($phone === null) {
            return redirect()->route('merchant.apply');
        }

        try {
            $application = VerifyApplicantPhone::run($phone, $request->code(), app()->getLocale());
        } catch (OnboardingRefused $refused) {
            if ($refused->reason !== OnboardingRefusalReason::PhoneRegistered) {
                throw $refused;
            }

            return redirect()->route('merchant.apply')
                ->with('status', $refused->reason->value)
                ->with('onboarding_registered_phone', LibyanPhone::display($phone));
        }

        ApplicantSession::verify($request->session(), $application);

        return redirect()->route('merchant.application');
    }
}
