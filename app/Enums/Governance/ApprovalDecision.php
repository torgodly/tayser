<?php

declare(strict_types=1);

namespace App\Enums\Governance;

/**
 * What a checker decides on a pending approval request.
 */
enum ApprovalDecision: string
{
    case Approve = 'approve';
    case Reject = 'reject';
}
