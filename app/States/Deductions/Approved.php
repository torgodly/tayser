<?php

declare(strict_types=1);

namespace App\States\Deductions;

/**
 * The bank approved the results; installments, ledger and notifications are updated (GS7-01).
 */
final class Approved extends DeductionBatchStatus
{
    public static string $name = 'approved';
}
