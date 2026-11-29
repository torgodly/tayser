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
 * Operations propose lifting a store's suspension; like the suspension it needs the general
 * manager's approval (ADR 0003 §1).
 */
class ProposeMerchantReinstatement
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, string $reason): ApprovalRequest
    {
        return RequestApproval::run($actor, MerchantSuspensionChange::reinstatement(), $reason, $merchant);
    }
}
