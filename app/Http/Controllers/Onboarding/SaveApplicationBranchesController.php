<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\SaveApplicationBranches;
use App\Enums\Organizations\ApplicationStepPage;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Onboarding\BranchesRequest;
use Illuminate\Http\RedirectResponse;

/**
 * MW-0.4 step 4: saves the branch list.
 */
class SaveApplicationBranchesController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(BranchesRequest $request): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);
        SaveApplicationBranches::run($context->applicant, $context->application, $request->branches());

        return $this->nextStep(ApplicationStepPage::Branches);
    }
}
