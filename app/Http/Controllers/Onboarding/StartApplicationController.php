<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\StartMerchantApplication;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Identity\OtpResendTooSoon;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ApplicantSession;
use App\Http\Requests\Auth\PhoneRequest;
use App\Support\Phone\LibyanPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * MW-0.4 step 0.1: the owner's phone. A number already linked to a store or staff account is sent
 * to sign in («الرقم مسجّل مسبقاً»); any other number gets a code and goes to step 0.2.
 */
class StartApplicationController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('merchant/onboarding/phone', [
            'registered_phone' => $request->session()->get('onboarding_registered_phone'),
        ]);
    }

    public function store(PhoneRequest $request): RedirectResponse
    {
        $phone = LibyanPhone::parse($request->phone());

        if ($phone === null) {
            return back()->withErrors(['phone' => __('validation.phone', ['attribute' => __('validation.attributes.phone')])]);
        }

        try {
            $challenge = StartMerchantApplication::run($phone, app()->getLocale());
            ApplicantSession::codeSent($request->session(), OtpPurpose::MerchantApplication, $challenge->resend_available_at);
        } catch (OtpResendTooSoon $tooSoon) {
            // A code to this number is already on its way: continue to it.
            ApplicantSession::codeSent($request->session(), OtpPurpose::MerchantApplication, now()->addSeconds($tooSoon->secondsLeft));
        } catch (OnboardingRefused $refused) {
            if ($refused->reason !== OnboardingRefusalReason::PhoneRegistered) {
                throw $refused;
            }

            return redirect()->route('merchant.apply')
                ->with('status', $refused->reason->value)
                ->with('onboarding_registered_phone', LibyanPhone::display($phone));
        }

        ApplicantSession::startPending($request->session(), $phone);

        return redirect()->route('merchant.apply.code');
    }
}
