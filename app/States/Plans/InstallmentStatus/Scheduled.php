<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentStatus;

/**
 * A future month: not sent to the bank yet.
 */
final class Scheduled extends InstallmentStatus
{
    public static string $name = 'scheduled';
}
