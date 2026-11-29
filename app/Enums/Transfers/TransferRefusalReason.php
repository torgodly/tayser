<?php

declare(strict_types=1);

namespace App\Enums\Transfers;

/**
 * Stable reason codes for refusing a transfer-account step (MW-11.4, B-6.2).
 */
enum TransferRefusalReason: string
{
    case AccountChangeOpen = 'account_change_open';
    case HolderMismatch = 'holder_mismatch';
    case SameAccount = 'same_account';
    case InvalidIban = 'invalid_iban';
    case BankNotPartner = 'bank_not_partner';
    case WrongStep = 'wrong_step';
    case NoteRequired = 'note_required';

    public function message(): string
    {
        return __('transfers.refusals.'.$this->value);
    }
}
