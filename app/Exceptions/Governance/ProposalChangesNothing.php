<?php

declare(strict_types=1);

namespace App\Exceptions\Governance;

use App\Exceptions\DomainRefusal;

/**
 * The proposed value equals the current one.
 */
final class ProposalChangesNothing extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('governance.approvals.no_change');
    }

    public function field(): string
    {
        return 'payload';
    }
}
