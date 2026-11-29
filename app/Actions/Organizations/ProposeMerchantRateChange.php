<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Governance\RequestApproval;
use App\Data\Organizations\MerchantRateChange;
use App\Models\ApprovalRequest;
use App\Models\Merchant;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Operations propose a new rate p for a store (A-3.2 «تغيير النسبة»); the general manager approves
 * it and the current rate stays until then (A3-04).
 */
class ProposeMerchantRateChange
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, int $rateBps, string $reason): ApprovalRequest
    {
        return RequestApproval::run($actor, new MerchantRateChange($rateBps), $reason, $merchant);
    }
}
