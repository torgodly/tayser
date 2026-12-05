<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

/**
 * Inspection confirmed the defect but no piece is in stock: ordered from the supplier («لا يتوفر بديل»).
 */
final class NoReplacement extends ReplacementStatus
{
    public static string $name = 'no_replacement';
}
