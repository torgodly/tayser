<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentStatus;

/**
 * In this month's deduction batch (R3.4 «قابل للخصم»).
 */
final class Due extends InstallmentStatus
{
    public static string $name = 'due';
}
