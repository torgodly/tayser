<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

/**
 * Requested within the 7 days; the store has 2 business days to answer («جديد»).
 */
final class NewRequest extends ReplacementStatus
{
    public static string $name = 'new';
}
