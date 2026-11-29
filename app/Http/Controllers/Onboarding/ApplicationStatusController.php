<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use App\States\Organizations\Draft;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * MW-0.6 «حالة الطلب»: under review, missing items, rejected or the activated store; followed from any
 * device with the same phone. A draft goes back to the landing page.
 */
class ApplicationStatusController extends Controller
{
    use ResolvesApplicant;

    public function show(Request $request): Response|RedirectResponse
    {
        $context = $this->applicant($request);

        if ($context->application->status instanceof Draft) {
            return redirect()->route('merchant.application');
        }

        return Inertia::render('merchant/onboarding/status', [
            'application' => $this->applicationProps($context),
        ]);
    }
}
