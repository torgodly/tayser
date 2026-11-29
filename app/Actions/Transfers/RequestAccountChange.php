<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Actions\Identity\IssueOtpChallenge;
use App\Data\Transfers\TransferAccountDetails;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Transfers\TransferRefusalReason;
use App\Exceptions\Transfers\TransferRefused;
use App\Models\AccountChangeRequest;
use App\Models\Merchant;
use App\Models\User;
use App\States\Transfers\PendingOtp;
use App\Support\Text\ArabicName;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The owner asks to be paid into a new account in the store's name (MW-11.4, GS9-01) and receives a
 * code to confirm it. Nothing changes before both Tayser and the bank confirm. Only one change may
 * be under way; an unconfirmed request is replaced by the new details. The code is issued in the
 * same transaction and kept on the request, so a refused code (sent too soon) leaves the details
 * unchanged, and a code sent for earlier details never confirms new ones.
 */
class RequestAccountChange
{
    use AsAction;

    public function handle(User $owner, Merchant $merchant, TransferAccountDetails $details): AccountChangeRequest
    {
        Gate::forUser($owner)->authorize('request', [AccountChangeRequest::class, $merchant]);

        if (! ArabicName::same($details->holder(), $merchant->legal_name)) {
            throw new TransferRefused(TransferRefusalReason::HolderMismatch);
        }

        $request = DB::transaction(function () use ($owner, $merchant, $details): AccountChangeRequest {
            $locked = Merchant::query()->lockForUpdate()->findOrFail($merchant->id);

            if ($locked->activeTransferAccount()->first()?->isSameAccountAs($details->iban) === true) {
                throw new TransferRefused(TransferRefusalReason::SameAccount);
            }

            $open = $locked->accountChangeRequests()->open()->with('account')->first();

            if ($open !== null && ! $open->status instanceof PendingOtp) {
                throw new TransferRefused(TransferRefusalReason::AccountChangeOpen);
            }

            $request = $open === null ? OpenTransferAccount::run($locked, $details, $owner) : $this->replace($open, $details, $owner);
            $request->otpChallenge()->associate(IssueOtpChallenge::run($owner->phone, OtpPurpose::AccountChange, $owner->preferredLocale()))->save();

            return $request;
        });

        return $request;
    }

    private function replace(AccountChangeRequest $request, TransferAccountDetails $details, User $owner): AccountChangeRequest
    {
        $request->account->setIban($details->iban)->fill(['holder_name' => $details->holder()])->bank()->associate($details->bank)->save();
        $request->bank()->associate($details->bank)->requestedBy()->associate($owner)->save();

        return $request;
    }
}
