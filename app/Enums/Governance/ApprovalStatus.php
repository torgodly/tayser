<?php

declare(strict_types=1);

namespace App\Enums\Governance;

/**
 * The lifecycle of a maker-checker request (ADR 0003 §1).
 */
enum ApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}
