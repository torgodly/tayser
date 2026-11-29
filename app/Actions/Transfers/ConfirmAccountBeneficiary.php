<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Actions\Organizations\NotifyMerchantOwners;
use App\Actions\Organizations\NotifyOrganizationTeam;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Organizations\MerchantMessage;
use App\Enums\Organizations\OnboardingAlert;
use App\Models\AccountChangeRequest;
use App\Models\User;
use App\Notifications\Organizations\OnboardingNotification;
use App\States\Transfers\Active;
use App\States\Transfers\BankConfirming;
use App\Support\Transfers\AccountChangeAudit;
use App\Support\Transfers\LockedAccountChange;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank confirms the beneficiary after Tayser's ownership check (B-6.2 «تأكيد المستفيد»): the new
 * account becomes the merchant's only active one, every future transfer goes to it and paused
 * transfers resume. The merchant and Tayser are told.
 */
class ConfirmAccountBeneficiary
{
    use AsAction;

    public function handle(User $actor, AccountChangeRequest $request): AccountChangeRequest
    {
        Gate::forUser($actor)->authorize('confirmBeneficiary', $request);

        return DB::transaction(function () use ($actor, $request): AccountChangeRequest {
            $locked = LockedAccountChange::in($request, BankConfirming::class);

            $locked->merchant->transferAccounts()->where('is_active', true)->update(['is_active' => false, 'deactivated_at' => now()]);
            $locked->account->forceFill(['is_active' => true, 'bank_confirmed_at' => now()])->bankConfirmedBy()->associate($actor)->save();
            $locked->forceFill(['decided_at' => now()]);
            $locked->status->transitionTo(Active::class);

            AccountChangeAudit::record(AuditEvent::AccountBeneficiaryConfirmed, $actor, $locked, BankConfirming::$name);
            $subject = ['account_change' => $locked->public_id, 'reference' => $locked->reference(), 'merchant' => $locked->merchant->trade_name];
            NotifyOrganizationTeam::run(null, AdminPermission::MerchantsVerifyOwnership, OnboardingNotification::about(OnboardingAlert::AccountChangeConfirmed, $subject));
            NotifyMerchantOwners::run($locked->merchant, MerchantMessage::AccountChangeConfirmed, OnboardingAlert::AccountChangeConfirmed, ['account' => $locked->account->maskedIban()], $subject);

            return $locked;
        });
    }
}
