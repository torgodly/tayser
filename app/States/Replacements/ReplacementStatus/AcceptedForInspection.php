<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

/**
 * Accepted for inspection; the product is on its way to the branch (brought by the customer or collected).
 */
final class AcceptedForInspection extends ReplacementStatus
{
    public static string $name = 'accepted_for_inspection';
}
