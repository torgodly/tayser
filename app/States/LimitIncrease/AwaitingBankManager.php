<?php

declare(strict_types=1);

namespace App\States\LimitIncrease;

/**
 * Above the officer's authority: the officer recommended and a bank manager decides (B-4.2).
 */
final class AwaitingBankManager extends LimitIncreaseStatus
{
    public static string $name = 'awaiting_bank_manager';
}
