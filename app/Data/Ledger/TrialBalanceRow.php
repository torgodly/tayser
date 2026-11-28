<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Models\LedgerAccount;
use App\Support\Money\Lyd;

/**
 * One account of a trial balance: its total debits and credits and the net on either side.
 */
final readonly class TrialBalanceRow
{
    public function __construct(
        public LedgerAccount $account,
        public Lyd $debit,
        public Lyd $credit,
    ) {}

    public function debitBalance(): Lyd
    {
        $net = $this->debit->minus($this->credit);

        return $net->isNegative() ? Lyd::zero() : $net;
    }

    public function creditBalance(): Lyd
    {
        $net = $this->credit->minus($this->debit);

        return $net->isNegative() ? Lyd::zero() : $net;
    }

    /**
     * The balance on the account's normal side (negative when the account is in reverse).
     */
    public function balance(): Lyd
    {
        return $this->account->balanceFrom($this->debit->dirham(), $this->credit->dirham());
    }
}
