<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\VerifiedApplicant;
use App\Data\Transfers\TransferAccountDetails;
use App\Enums\Organizations\ApplicationStep;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use App\Support\Organizations\ApplicationProgress;
use App\Support\Organizations\LockedApplication;
use App\Support\Text\ArabicName;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Step 6 (MW-0.4): the account the store will be paid into, at a partner bank, in the name on the
 * commercial register. A different holder is refused at once («الحساب لا يطابق السجل»); after
 * approval Tayser verifies the ownership and the bank confirms the beneficiary (GS1-03).
 */
class SaveApplicationTransferAccount
{
    use AsAction;

    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, TransferAccountDetails $account): MerchantApplication
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);

        return DB::transaction(function () use ($application, $account): MerchantApplication {
            $locked = LockedApplication::editable($application);
            $legalName = $locked->legalName() ?? throw new OnboardingRefused(OnboardingRefusalReason::Incomplete);

            if (! ArabicName::same($account->holder(), $legalName)) {
                throw new OnboardingRefused(OnboardingRefusalReason::HolderMismatch);
            }

            $locked->forceFill(['transfer_iban' => $account->iban, 'transfer_holder_name' => $account->holder()])
                ->transferBank()->associate($account->bank);

            return ApplicationProgress::save($locked, ApplicationStep::TransferAccount);
        });
    }
}
