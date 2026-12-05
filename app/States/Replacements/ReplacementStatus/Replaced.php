<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

/**
 * The replacement was handed over; the installments go on unchanged («تم الاستبدال»).
 */
final class Replaced extends ReplacementStatus
{
    public static string $name = 'replaced';
}
