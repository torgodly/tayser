<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentStatus;

/**
 * This month failed and a new installment was added after the plan's last one (R4.3).
 */
final class MovedToEnd extends InstallmentStatus
{
    public static string $name = 'moved_to_end';
}
