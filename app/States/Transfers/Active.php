<?php

declare(strict_types=1);

namespace App\States\Transfers;

/**
 * Confirmed by both Tayser and the bank; transfers now go to this account.
 */
final class Active extends AccountChangeStatus
{
    public static string $name = 'active';
}
