<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\Organizations\SaveApplicationTransferAccount;
use App\Data\Transfers\TransferAccountDetails;
use App\Enums\Organizations\ApplicationStepPage;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Http\Controllers\Controller;
use App\Http\Onboarding\ResolvesApplicant;
use App\Http\Requests\Onboarding\TransferAccountRequest;
use Illuminate\Http\RedirectResponse;

/**
 * MW-0.4 step 6: saves the transfer account («نتحقق من الحساب»); a different holder shows «الحساب لا يطابق».
 */
class SaveTransferAccountController extends Controller
{
    use ResolvesApplicant;

    public function __invoke(TransferAccountRequest $request): RedirectResponse
    {
        $context = $this->applicant($request, editable: true);

        try {
            SaveApplicationTransferAccount::run($context->applicant, $context->application, new TransferAccountDetails($request->bank(), $request->iban(), $request->holderName()));
        } catch (OnboardingRefused $refused) {
            $this->expect($refused, OnboardingRefusalReason::HolderMismatch);

            // The typed bank and IBAN come back with the refusal, so «تعديل الحساب» keeps them (QA MW0-10).
            return $this->refused(ApplicationStepPage::TransferAccount, $refused->reason->value, [
                'holder_name' => trim($request->holderName()), 'legal_name' => $context->application->legalName(),
                'bank' => $request->bank()->public_id, 'iban' => trim($request->iban()),
            ]);
        }

        // The bank confirms the beneficiary after approval (GS1-03): say so, then continue.
        return redirect()->route('merchant.application.step', ApplicationStepPage::TransferAccount)->with('status', 'account_checking');
    }
}
