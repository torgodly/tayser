<?php

declare(strict_types=1);

namespace App\Models\Contracts;

use App\Enums\Governance\SensitiveField;
use App\Models\User;

/**
 * A record with masked fields (national ID, salary). Each subject decides who may reveal them on
 * top of the portal's reveal permission: in Phase 1 the Customer allows its own bank's staff and
 * Tayser's, never merchants (ADR 0003 §4).
 */
interface HasSensitiveFields
{
    public function allowsSensitiveRevealTo(User $viewer, SensitiveField $field): bool;
}
