<?php

declare(strict_types=1);

namespace App\States\Deductions;

/**
 * Every installment has a result and every discrepancy a decision (B-5.2 «مراجعة الفروق»).
 */
final class Reconciled extends DeductionBatchStatus
{
    public static string $name = 'reconciled';
}
