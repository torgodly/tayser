<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\PreviewMerchantAgreement;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ApplicantSession;
use App\Http\Onboarding\ResolvesApplicant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The merchant agreement itself («اتفاقية التاجر», opened from the MW-0.5 row in a new tab): a printable RTL page with
 * the approved terms filled in. Opening it is what unlocks «قرأت الاتفاقية…» and the code (QA MW0-5).
 */
class AgreementDocumentController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(Request $request): Response
    {
        $context = $this->approvedApplicant($request);
        ApplicantSession::agreementRead($request->session());

        return Inertia::render('merchant/onboarding/agreement-document', [
            'terms' => PreviewMerchantAgreement::run($context->applicant, $context->application),
            'store' => $context->application->business['trade_name'] ?? $context->application->legalName(),
            'legal_name' => $context->application->legalName(),
            'cr_number' => $context->application->cr_number,
        ]);
    }
}
