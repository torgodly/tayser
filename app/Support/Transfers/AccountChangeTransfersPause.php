<?php

declare(strict_types=1);

namespace App\Support\Transfers;

use App\Contracts\Transfers\MerchantTransfersPaused;
use App\Enums\Transfers\TransferPauseReason;
use App\Models\Merchant;
use App\Models\TransferAccount;

/**
 * Transfers to a merchant wait while an account change the owner confirmed is under review, and
 * whenever the merchant has no account confirmed by both Tayser and the bank (GS1-03, GS9-01).
 */
final class AccountChangeTransfersPause implements MerchantTransfersPaused
{
    public function isPausedFor(Merchant $merchant): bool
    {
        return $this->reasonFor($merchant) !== null;
    }

    public function reasonFor(Merchant $merchant): ?TransferPauseReason
    {
        if ($merchant->accountChangeRequests()->pausingTransfers()->exists()) {
            return TransferPauseReason::AccountChangePending;
        }

        return $merchant->transferAccounts()->usable()->exists() ? null : TransferPauseReason::NoConfirmedAccount;
    }

    public function payableAccount(Merchant $merchant): ?TransferAccount
    {
        return $this->isPausedFor($merchant) ? null : $merchant->transferAccounts()->usable()->with('bank')->first();
    }
}
