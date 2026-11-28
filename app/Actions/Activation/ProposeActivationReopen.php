<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Actions\Governance\RequestApproval;
use App\Data\Activation\ActivationReopen;
use App\Models\ActivationRequest;
use App\Models\ApprovalRequest;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Proposes reopening a rejected activation request (B-2.4); a bank manager other than the proposer
 * approves it through the maker-checker engine, within 7 days of the rejection.
 */
class ProposeActivationReopen
{
    use AsAction;

    public function handle(User $actor, ActivationRequest $request, string $reason): ApprovalRequest
    {
        return RequestApproval::run($actor, new ActivationReopen, $reason, $request);
    }
}
