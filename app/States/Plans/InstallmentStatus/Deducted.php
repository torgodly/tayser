<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentStatus;

/**
 * The bank took the full installment from the salary, or it was paid at a branch (R3.4 «تم الخصم»).
 */
final class Deducted extends InstallmentStatus
{
    public static string $name = 'deducted';
}
