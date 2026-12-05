<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

/**
 * The store refused with a reason; the product goes back to the customer as it is («مرفوض»).
 */
final class Rejected extends ReplacementStatus
{
    public static string $name = 'rejected';
}
