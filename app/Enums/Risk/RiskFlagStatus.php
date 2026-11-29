<?php

declare(strict_types=1);

namespace App\Enums\Risk;

use App\Enums\Concerns\LabelledInCollections;

/**
 * A flag's status (docs/domain.md §2). Only `active` and `lifted` are stored; `lift_requested` is
 * shown while a lift approval is pending, because the approval engine has no reject hook that
 * could set it back (ADR 0006).
 */
enum RiskFlagStatus: string
{
    use LabelledInCollections;

    case Active = 'active';
    case LiftRequested = 'lift_requested';
    case Lifted = 'lifted';
}
