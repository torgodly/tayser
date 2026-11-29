<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentStatus;

/**
 * Paid to the merchant in the bank's monthly transfer (R3.4 «تم التحويل للتاجر»).
 */
final class Transferred extends InstallmentStatus
{
    public static string $name = 'transferred';
}
