<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Models\ApprovalRequest;
use App\Models\User;

/**
 * For approval types whose proposal changes nothing until it is approved (a rate, a policy, a
 * pending adjustment that only exists as the request's subject): rejecting or withdrawing the
 * request leaves nothing to undo.
 */
trait IgnoresClosedProposals
{
    public function onRejected(ApprovalRequest $request, User $decider): void {}

    public function onCancelled(ApprovalRequest $request, User $requester): void {}
}
