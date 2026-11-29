<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\ListPartnerBanks;
use App\Enums\Organizations\ApplicationStepPage;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * MW-0.4 steps 1–8: each step's page, never forward of the first unfinished step. The saves are their
 * own controllers (Save*Controller); progress is kept for any device for 30 days.
 */
class ApplicationStepController extends Controller
{
    use ResolvesApplicant;

    public function show(Request $request, ApplicationStepPage $step): Response|RedirectResponse
    {
        $context = $this->applicant($request, editable: true);
        $resume = ApplicationStepPage::of($context->application->resumeStep());

        if ($step->step()->value > $resume->step()->value) {
            return redirect()->route('merchant.application.step', $resume);
        }

        return Inertia::render($step->component(), [
            'application' => $this->applicationProps($context),
            'banks' => $step === ApplicationStepPage::TransferAccount ? ListPartnerBanks::run() : [],
            'reading' => $request->session()->get('onboarding_reading'),
            'refusal' => $request->session()->get('onboarding_refusal'),
        ]);
    }
}
