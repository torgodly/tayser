<?php

declare(strict_types=1);

namespace App\States\Transfers;

/**
 * Requested by the owner; waits for the code texted to the owner's phone (MW-11.4).
 */
final class PendingOtp extends AccountChangeStatus
{
    public static string $name = 'pending_otp';
}
