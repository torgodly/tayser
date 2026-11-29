<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Actions\Organizations\NotifyOrganizationTeam;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Organizations\OnboardingAlert;
use App\Enums\Transfers\TransferRefusalReason;
use App\Exceptions\Transfers\TransferRefused;
use App\Models\AccountChangeRequest;
use App\Models\User;
use App\Notifications\Organizations\OnboardingNotification;
use App\States\Transfers\BankConfirming;
use App\States\Transfers\TayserReview;
use App\Support\Text\ArabicName;
use App\Support\Transfers\AccountChangeAudit;
use App\Support\Transfers\LockedAccountChange;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser operations confirm the account belongs to the store (A-3.3 «تأكيد الملكية وإرسال
 * للمصرف»): the holder must be the legal name on the commercial register, otherwise the request is
 * rejected instead (GS1-05). The bank of the new account then confirms the beneficiary.
 */
class VerifyAccountOwnership
{
    use AsAction;

    public function handle(User $actor, AccountChangeRequest $request): AccountChangeRequest
    {
        Gate::forUser($actor)->authorize('verify', $request);

        return DB::transaction(function () use ($actor, $request): AccountChangeRequest {
            $locked = LockedAccountChange::in($request, TayserReview::class);

            if (! ArabicName::same($locked->account->holder_name, $locked->merchant->legal_name)) {
                throw new TransferRefused(TransferRefusalReason::HolderMismatch);
            }

            $locked->account->forceFill(['tayser_verified_at' => now()])->tayserVerifiedBy()->associate($actor)->save();
            $locked->status->transitionTo(BankConfirming::class);

            AccountChangeAudit::record(AuditEvent::AccountOwnershipVerified, $actor, $locked, TayserReview::$name);
            NotifyOrganizationTeam::run($locked->bank, BankPermission::MerchantAccountsConfirm, OnboardingNotification::about(
                OnboardingAlert::BeneficiaryConfirmationNeeded,
                ['account_change' => $locked->public_id, 'reference' => $locked->reference(), 'merchant' => $locked->merchant->trade_name],
            ));

            return $locked;
        });
    }
}
