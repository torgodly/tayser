<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Actions\Identity\VerifyPhoneCode;
use App\Actions\Organizations\NotifyMerchantOwners;
use App\Actions\Organizations\NotifyOrganizationTeam;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Organizations\MerchantMessage;
use App\Enums\Organizations\OnboardingAlert;
use App\Enums\Transfers\TransferRefusalReason;
use App\Exceptions\Transfers\TransferRefused;
use App\Models\AccountChangeRequest;
use App\Models\User;
use App\Notifications\Organizations\OnboardingNotification;
use App\States\Transfers\PendingOtp;
use App\States\Transfers\TayserReview;
use App\Support\Transfers\AccountChangeAudit;
use App\Support\Transfers\LockedAccountChange;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The owner confirms the change with the code on their phone (MW-11.4 «رمز على هاتف المالك قبل
 * المراجعة»). The request goes to Tayser's ownership check and the merchant's transfers wait
 * until it is resolved (GS9-01).
 */
class ConfirmAccountChangeCode
{
    use AsAction;

    public function handle(User $owner, AccountChangeRequest $request, string $code): AccountChangeRequest
    {
        Gate::forUser($owner)->authorize('request', [AccountChangeRequest::class, $request->merchant]);

        if (! $request->status instanceof PendingOtp) {
            throw new TransferRefused(TransferRefusalReason::WrongStep);
        }

        VerifyPhoneCode::run($owner->phone, OtpPurpose::AccountChange, $code);

        return DB::transaction(function () use ($owner, $request): AccountChangeRequest {
            $locked = LockedAccountChange::in($request, PendingOtp::class);
            $locked->forceFill(['owner_confirmed_at' => now()]);
            $locked->status->transitionTo(TayserReview::class);

            AccountChangeAudit::record(AuditEvent::AccountChangeRequested, $owner, $locked, PendingOtp::$name);
            NotifyOrganizationTeam::run(null, AdminPermission::MerchantsVerifyOwnership, OnboardingNotification::about(
                OnboardingAlert::OwnershipReviewNeeded,
                ['account_change' => $locked->public_id, 'reference' => $locked->reference(), 'merchant' => $locked->merchant->trade_name],
            ));
            NotifyMerchantOwners::run($locked->merchant, MerchantMessage::AccountChangeUnderReview, OnboardingAlert::OwnershipReviewNeeded, ['account' => $locked->account->maskedIban()]);

            return $locked;
        });
    }
}
