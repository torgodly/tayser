<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentPlanStatus;

/**
 * Installments are still being collected (MW-6.2).
 */
final class Active extends InstallmentPlanStatus
{
    public static string $name = 'active';
}
