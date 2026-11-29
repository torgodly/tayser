<?php

declare(strict_types=1);

namespace App\Enums\Risk;

use App\Enums\Concerns\LabelledInCollections;

/**
 * A flag's status (docs/domain.md §2): `lift_requested` while a lift approval is pending, back to
 * `active` when it is rejected or withdrawn (the approval engine's hooks, ADR 0006).
 */
enum RiskFlagStatus: string
{
    use LabelledInCollections;

    case Active = 'active';
    case LiftRequested = 'lift_requested';
    case Lifted = 'lifted';
}
