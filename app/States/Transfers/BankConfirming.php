<?php

declare(strict_types=1);

namespace App\States\Transfers;

/**
 * Ownership verified by Tayser; the bank registers and confirms the beneficiary (B-6.2).
 */
final class BankConfirming extends AccountChangeStatus
{
    public static string $name = 'bank_confirming';
}
