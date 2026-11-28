<?php

declare(strict_types=1);

namespace App\Exceptions\Governance;

use App\Exceptions\DomainRefusal;

/**
 * The request was already decided, cancelled or has expired.
 */
final class ApprovalNotPending extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('governance.approvals.not_pending');
    }

    public function field(): string
    {
        return 'approval';
    }
}
