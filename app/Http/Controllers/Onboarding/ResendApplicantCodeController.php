<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\StartMerchantApplication;
use App\Enums\Identity\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ApplicantSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * MW-0.4 «لم يصل الرمز»: a new code to the pending phone, 45 seconds after the previous one.
 */
class ResendApplicantCodeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $phone = ApplicantSession::pendingPhone($request->session());

        if ($phone === null) {
            return redirect()->route('merchant.apply');
        }

        $challenge = StartMerchantApplication::run($phone, app()->getLocale());
        ApplicantSession::codeSent($request->session(), OtpPurpose::MerchantApplication, $challenge->resend_available_at);

        return back()->with('status', 'code_resent');
    }
}
