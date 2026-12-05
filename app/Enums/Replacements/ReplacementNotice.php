<?php

declare(strict_types=1);

namespace App\Enums\Replacements;

/**
 * What merchant staff are told about replacement requests (the bell, MW-1.3). Words live in the frontend
 * `notifications.kinds.replacements.<value>`.
 */
enum ReplacementNotice: string
{
    case Requested = 'requested';
    case Escalated = 'escalated';
    case Disputed = 'disputed';
    case Arbitrated = 'arbitrated';
}
