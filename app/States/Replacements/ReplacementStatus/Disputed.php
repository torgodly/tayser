<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

/**
 * The customer disputed the refusal; Tayser's support reviews it («قيد مراجعة الدعم»).
 */
final class Disputed extends ReplacementStatus
{
    public static string $name = 'disputed';
}
