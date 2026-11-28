<?php

declare(strict_types=1);

namespace App\Exceptions\Governance;

use App\Exceptions\DomainRefusal;

/**
 * The person who proposed a change cannot also approve or reject it (ADR 0003 §1).
 */
final class SelfApprovalNotAllowed extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('governance.approvals.self_approval');
    }

    public function field(): string
    {
        return 'approval';
    }
}
