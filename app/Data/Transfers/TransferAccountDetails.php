<?php

declare(strict_types=1);

namespace App\Data\Transfers;

use App\Enums\Organizations\BankStatus;
use App\Enums\Transfers\TransferRefusalReason;
use App\Exceptions\Transfers\TransferRefused;
use App\Models\Bank;
use App\Support\Transfers\Iban;

/**
 * An account to pay a merchant into (MW-0.4 step 6, MW-11.4): a partner bank, a valid Libyan IBAN
 * and the holder's name, which must be the store's legal name.
 */
final readonly class TransferAccountDetails
{
    public string $iban;

    public function __construct(public Bank $bank, string $iban, public string $holderName)
    {
        $this->iban = Iban::normalise($iban);

        if (! Iban::isValid($this->iban)) {
            throw new TransferRefused(TransferRefusalReason::InvalidIban);
        }

        if ($bank->status !== BankStatus::Active) {
            throw new TransferRefused(TransferRefusalReason::BankNotPartner);
        }
    }

    public function holder(): string
    {
        return trim($this->holderName);
    }
}
