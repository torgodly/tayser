<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Actions\Identity\ConsumeOtpChallenge;
use App\Actions\Identity\VerifyOtpChallenge;
use App\Actions\Organizations\NotifyMerchantOwners;
use App\Actions\Organizations\NotifyOrganizationTeam;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Organizations\MerchantMessage;
use App\Enums\Organizations\OnboardingAlert;
use App\Enums\Transfers\TransferRefusalReason;
use App\Exceptions\Identity\OtpExpired;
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
 * until it is resolved (GS9-01). Only the code sent for the request's current details confirms
 * it, and it is consumed in the same transaction as the confirmation.
 */
class ConfirmAccountChangeCode
{
    use AsAction;

    public function handle(User $owner, AccountChangeRequest $request, string $code): AccountChangeRequest
    {
        Gate::forUser($owner)->authorize('request', [AccountChangeRequest::class, $request->merchant]);
        $request->refresh();

        if (! $request->status instanceof PendingOtp) {
            throw new TransferRefused(TransferRefusalReason::WrongStep);
        }

        $challenge = $request->otpChallenge ?? throw new TransferRefused(TransferRefusalReason::WrongStep);
        VerifyOtpChallenge::run($challenge, $code, consume: false);

        return DB::transaction(function () use ($owner, $request, $challenge): AccountChangeRequest {
            $locked = LockedAccountChange::in($request, PendingOtp::class);

            if ($locked->otp_challenge_id !== $challenge->id) {
                throw new OtpExpired;
            }

            ConsumeOtpChallenge::run($challenge);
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
