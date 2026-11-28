<?php

declare(strict_types=1);

namespace App\Exceptions\Governance;

use App\Exceptions\DomainRefusal;

/**
 * Another request for the same change is still waiting for a decision.
 */
final class ApprovalAlreadyPending extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('governance.approvals.already_pending');
    }

    public function field(): string
    {
        return 'approval';
    }
}
