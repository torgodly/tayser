<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Actions\Organizations\NotifyMerchantOwners;
use App\Actions\Organizations\NotifyOrganizationTeam;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Organizations\MerchantMessage;
use App\Enums\Organizations\OnboardingAlert;
use App\Enums\Transfers\AccountChangeRejectionReason;
use App\Enums\Transfers\TransferRefusalReason;
use App\Exceptions\Transfers\TransferRefused;
use App\Models\AccountChangeRequest;
use App\Models\User;
use App\Notifications\Organizations\OnboardingNotification;
use App\States\Transfers\BankConfirming;
use App\States\Transfers\Rejected;
use App\States\Transfers\TayserReview;
use App\Support\Transfers\AccountChangeAudit;
use App\Support\Transfers\LockedAccountChange;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser (during its ownership check) or the bank (during the beneficiary confirmation) refuses the
 * new account with a reason (A-3.3, B-6.2, GS9-02), typically an account in someone else's name.
 * The reason reaches the merchant and Tayser, and transfers stay on the current account.
 */
class RejectAccountChange
{
    use AsAction;

    public const int MIN_NOTE_LENGTH = 5;

    public function handle(User $actor, AccountChangeRequest $request, AccountChangeRejectionReason $reason, ?string $note = null): AccountChangeRequest
    {
        $step = $request->fresh()?->status instanceof BankConfirming ? BankConfirming::class : TayserReview::class;
        Gate::forUser($actor)->authorize($step === BankConfirming::class ? 'confirmBeneficiary' : 'verify', $request);
        $note = $note === null || trim($note) === '' ? null : trim($note);

        if ($reason->requiresNote() && mb_strlen((string) $note) < self::MIN_NOTE_LENGTH) {
            throw new TransferRefused(TransferRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $request, $reason, $note, $step): AccountChangeRequest {
            $locked = LockedAccountChange::in($request, $step);
            $locked->forceFill(['rejection_reason' => $reason, 'rejection_note' => $note, 'decided_at' => now()])->rejectedBy()->associate($actor);
            $locked->status->transitionTo(Rejected::class);

            AccountChangeAudit::record(AuditEvent::AccountChangeRejected, $actor, $locked, $step::$name, $note, ['rejection_reason' => $reason->value]);
            $subject = ['account_change' => $locked->public_id, 'reference' => $locked->reference(), 'merchant' => $locked->merchant->trade_name];

            if ($step === BankConfirming::class) {
                NotifyOrganizationTeam::run(null, AdminPermission::MerchantsVerifyOwnership, OnboardingNotification::about(OnboardingAlert::AccountChangeRejected, $subject));
            }

            NotifyMerchantOwners::run($locked->merchant, MerchantMessage::AccountChangeRejected, OnboardingAlert::AccountChangeRejected, ['reason' => $note ?? fn (string $locale): string => $reason->label($locale)], $subject);

            return $locked;
        });
    }
}
