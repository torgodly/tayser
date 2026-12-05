<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

/**
 * The product is at the branch and being inspected («قيد الفحص»).
 */
final class Inspecting extends ReplacementStatus
{
    public static string $name = 'inspecting';
}
