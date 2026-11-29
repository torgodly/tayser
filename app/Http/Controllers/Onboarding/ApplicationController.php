<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\ShowApplicantApplication;
use App\Enums\Organizations\ApplicationStepPage;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ApplicantSession;
use App\States\Organizations\Approved;
use App\States\Organizations\Draft;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where a verified applicant lands: a new draft starts at step 1, a draft with progress offers to
 * continue («استكمال الطلب», kept 30 days), an approved application asks for the agreement
 * (MW-0.5) and every other state shows the application status (MW-0.6).
 */
class ApplicationController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $context = ApplicantSession::current($request->session());
        $application = $context?->application;

        return match (true) {
            $context === null || $application === null => redirect()->route('merchant.apply'),
            $application->status instanceof Approved => redirect()->route('merchant.application.agreement'),
            ! $application->status instanceof Draft => redirect()->route('merchant.application.status'),
            $application->resumeStep()->value === 1 && $application->commercial_register === null => redirect()->route('merchant.application.step', ApplicationStepPage::CommercialRegister),
            default => Inertia::render('merchant/onboarding/resume', [
                'application' => ShowApplicantApplication::run($context->applicant, $application),
            ]),
        };
    }
}
