<?php

declare(strict_types=1);

namespace App\Enums\Replacements;

use App\Enums\Concerns\LabelledInReplacements;

/**
 * Tayser's binding decision on a disputed or escalated request (GS10-02, A-5.2): the store must replace the product
 * (within 3 days, the installment unchanged), or the store's refusal stands.
 */
enum ArbitrationDecision: string
{
    use LabelledInReplacements;

    case Replace = 'replace';
    case UpholdRejection = 'uphold_rejection';
}
