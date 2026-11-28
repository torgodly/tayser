<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Actions\Governance\RequestApproval;
use App\Data\Ledger\LedgerAdjustmentChange;
use App\Exceptions\Ledger\AdjustmentReasonRequired;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The maker step of a manual adjustment in the actor's own book (B-8.1 «قيد تسوية»): records the
 * adjustment and asks a second person to approve it. Nothing is posted until they do; the maker
 * can only withdraw. A reason is required.
 */
class ProposeLedgerAdjustment
{
    use AsAction;

    public function handle(User $actor, LedgerAdjustmentChange $change, string $reason, ?string $reference = null): ApprovalRequest
    {
        if (trim($reason) === '') {
            throw new AdjustmentReasonRequired;
        }

        return DB::transaction(function () use ($actor, $change, $reason, $reference): ApprovalRequest {
            $adjustment = $actor->organization->ledgerAdjustments()->make(['reference' => $reference]);
            $adjustment->requestedBy()->associate($actor)->save();

            return RequestApproval::run($actor, $change, trim($reason), $adjustment);
        });
    }
}
