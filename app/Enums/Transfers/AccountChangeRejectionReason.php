<?php

declare(strict_types=1);

namespace App\Enums\Transfers;

/**
 * Why Tayser or the bank refuses a new transfer account (A-3.3, B-6.2, GS9-02); "other" needs a note.
 * The old account stays active.
 */
enum AccountChangeRejectionReason: string
{
    case HolderMismatch = 'holder_mismatch';
    case AccountNotFound = 'account_not_found';
    case Other = 'other';

    public function label(?string $locale = null): string
    {
        return __('transfers.enums.account_change_rejection_reason.'.$this->value, [], $locale);
    }

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }
}
