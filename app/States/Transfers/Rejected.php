<?php

declare(strict_types=1);

namespace App\States\Transfers;

/**
 * Refused by Tayser or the bank with a reason; transfers stay on the current account (GS9-02).
 */
final class Rejected extends AccountChangeStatus
{
    public static string $name = 'rejected';
}
