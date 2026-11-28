<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Governance\RequestApproval;
use App\Data\Organizations\BankLimitPolicyChange;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank's manager proposes a new limit policy (B11-03); it applies only once the bank's system
 * administrator approves it (B11-04), and the current policy stays until then.
 */
class ProposeBankLimitPolicy
{
    use AsAction;

    public function handle(User $actor, Bank $bank, BankLimitPolicyChange $change, string $reason): ApprovalRequest
    {
        return RequestApproval::run($actor, $change, $reason, $bank);
    }
}
