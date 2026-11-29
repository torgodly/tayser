<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentStatus;

/**
 * Sent to a manual bank in a deduction file; never marked paid until the bank confirms (R3.3).
 */
final class PendingBankConfirmation extends InstallmentStatus
{
    public static string $name = 'pending_bank_confirmation';
}
