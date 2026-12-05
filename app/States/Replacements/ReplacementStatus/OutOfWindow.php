<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

/**
 * Requested after the 7 days: the store may accept it in good will or send it to the agent's warranty.
 */
final class OutOfWindow extends ReplacementStatus
{
    public static string $name = 'out_of_window';
}
