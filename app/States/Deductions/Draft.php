<?php

declare(strict_types=1);

namespace App\States\Deductions;

/**
 * Prepared with the month's installments; not sent to the bank yet.
 */
final class Draft extends DeductionBatchStatus
{
    public static string $name = 'draft';
}
