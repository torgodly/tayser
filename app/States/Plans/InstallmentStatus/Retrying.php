<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentStatus;

/**
 * The first attempt failed; the bank tries again on the retry day (R3.4 «في إعادة المحاولة»).
 */
final class Retrying extends InstallmentStatus
{
    public static string $name = 'retrying';
}
