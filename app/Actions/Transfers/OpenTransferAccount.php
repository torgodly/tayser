<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Actions\Organizations\NotifyOrganizationTeam;
use App\Data\Transfers\TransferAccountDetails;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Organizations\OnboardingAlert;
use App\Models\AccountChangeRequest;
use App\Models\Merchant;
use App\Models\TransferAccount;
use App\Models\User;
use App\Notifications\Organizations\OnboardingNotification;
use App\States\Transfers\PendingOtp;
use App\States\Transfers\TayserReview;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Records a new, not yet usable account for a merchant and the request that brings it in. An owner's
 * change waits for their code (MW-11.4); the onboarding account was already confirmed by the owner's
 * submission code, so it goes straight to Tayser's ownership check (GS1-03). Runs in the caller's
 * transaction.
 */
class OpenTransferAccount
{
    use AsAction;

    public function handle(Merchant $merchant, TransferAccountDetails $details, ?User $requestedBy): AccountChangeRequest
    {
        $account = (new TransferAccount(['holder_name' => $details->holder()]))->setIban($details->iban);
        $account->merchant()->associate($merchant);
        $account->bank()->associate($details->bank)->save();

        $request = new AccountChangeRequest;
        $request->merchant()->associate($merchant);
        $request->account()->associate($account);
        $request->bank()->associate($details->bank);
        $request->previousAccount()->associate($merchant->activeTransferAccount()->first());
        $request->requestedBy()->associate($requestedBy);
        $request->forceFill([
            'status' => $requestedBy === null ? TayserReview::class : PendingOtp::class,
            'owner_confirmed_at' => $requestedBy === null ? now() : null,
        ])->save();

        if ($requestedBy === null) {
            NotifyOrganizationTeam::run(null, AdminPermission::MerchantsVerifyOwnership, OnboardingNotification::about(
                OnboardingAlert::OwnershipReviewNeeded,
                ['account_change' => $request->public_id, 'reference' => $request->reference(), 'merchant' => $merchant->trade_name],
            ));
        }

        return $request;
    }
}
