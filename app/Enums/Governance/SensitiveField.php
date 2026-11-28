<?php

declare(strict_types=1);

namespace App\Enums\Governance;

/**
 * Customer fields that are masked by default and revealed only with a reason (ADR 0003 §4).
 */
enum SensitiveField: string
{
    case NationalId = 'national_id';
    case Salary = 'salary';
}
