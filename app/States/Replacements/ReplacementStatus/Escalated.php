<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

/**
 * The store did not answer within 2 business days; Tayser's support follows it up («لدى الدعم»).
 */
final class Escalated extends ReplacementStatus
{
    public static string $name = 'escalated';
}
