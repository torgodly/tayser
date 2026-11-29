<?php

declare(strict_types=1);

namespace App\States\Deductions;

/**
 * The bank closed the month (B-5.4); corrections need a ledger adjustment.
 */
final class Closed extends DeductionBatchStatus
{
    public static string $name = 'closed';
}
