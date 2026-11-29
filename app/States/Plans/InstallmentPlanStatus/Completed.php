<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentPlanStatus;

/**
 * The last installment was collected; the capacity is back (GS14-01).
 */
final class Completed extends InstallmentPlanStatus
{
    public static string $name = 'completed';
}
