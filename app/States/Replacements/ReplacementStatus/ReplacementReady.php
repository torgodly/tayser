<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

/**
 * A new piece of the same product is reserved; it is handed over with the customer's code («البديل جاهز»).
 */
final class ReplacementReady extends ReplacementStatus
{
    public static string $name = 'replacement_ready';
}
