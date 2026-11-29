<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\ResumeRejectedApplication;
use App\Enums\Organizations\ApplicationStepPage;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * MW-0.6 «الطلب مرفوض»: reopens the application as a draft with its data kept.
 */
class ReapplyController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(Request $request): RedirectResponse
    {
        $context = $this->applicant($request);
        ResumeRejectedApplication::run($context->applicant, $context->application);

        return redirect()->route('merchant.application.step', ApplicationStepPage::CommercialRegister);
    }
}
