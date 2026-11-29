<?php

declare(strict_types=1);

namespace App\Contracts\Transfers;

use App\Enums\Transfers\TransferPauseReason;
use App\Models\Merchant;
use App\Models\TransferAccount;

/**
 * What the Transfers domain asks before paying a merchant (GS1-03, GS9-01, B6-03): no money goes to
 * an account that Tayser and the bank have not both confirmed, and nothing moves while an account
 * change is under review.
 */
interface MerchantTransfersPaused
{
    public function isPausedFor(Merchant $merchant): bool;

    public function reasonFor(Merchant $merchant): ?TransferPauseReason;

    /**
     * The account to pay into when transfers are not paused.
     */
    public function payableAccount(Merchant $merchant): ?TransferAccount;
}
