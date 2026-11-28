<?php

declare(strict_types=1);

namespace App\Enums\Governance;

/**
 * What an actor wants to do with an approval request: propose it (maker) or decide it (checker).
 */
enum ApprovalAbility: string
{
    case Request = 'request';
    case Decide = 'decide';
}
