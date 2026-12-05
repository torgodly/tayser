<?php

declare(strict_types=1);

namespace App\Enums\Replacements;

use App\Enums\Concerns\LabelledInReplacements;

/**
 * Why a request went to Tayser's support: the store did not answer within 2 business days (MW-5.4 «انتهت مهلة الرد»).
 */
enum EscalationReason: string
{
    use LabelledInReplacements;

    case NoResponse = 'no_response';
}
