<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentPlanStatus;

/**
 * The plan was cancelled; nothing more is collected.
 */
final class Cancelled extends InstallmentPlanStatus
{
    public static string $name = 'cancelled';
}
