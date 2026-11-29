<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Governance\RequestApproval;
use App\Data\Organizations\MerchantSuspensionChange;
use App\Models\ApprovalRequest;
use App\Models\Merchant;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Operations propose suspending a store with the reason the merchant will see (A-3.2 «إيقاف
 * المحل»); the general manager approves it. The approval's own reason is the note to the approver.
 */
class ProposeMerchantSuspension
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, string $merchantReason, string $reason): ApprovalRequest
    {
        return RequestApproval::run($actor, MerchantSuspensionChange::suspension($merchantReason), $reason, $merchant);
    }
}
