<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentStatus;

/**
 * The month's attempts failed (R3.4 «فشل»); the installment moves to the end of the plan.
 */
final class Failed extends InstallmentStatus
{
    public static string $name = 'failed';
}
