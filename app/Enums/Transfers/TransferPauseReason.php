<?php

declare(strict_types=1);

namespace App\Enums\Transfers;

/**
 * Why the monthly transfer to a merchant is held (GS9-01, B6-03): an account change is being
 * confirmed, or no account has been confirmed by both Tayser and the bank yet (GS1-03).
 */
enum TransferPauseReason: string
{
    case AccountChangePending = 'account_change_pending';
    case NoConfirmedAccount = 'no_confirmed_account';

    public function label(?string $locale = null): string
    {
        return __('transfers.enums.transfer_pause_reason.'.$this->value, [], $locale);
    }
}
