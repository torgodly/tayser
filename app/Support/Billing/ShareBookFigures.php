<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Data\Ledger\LedgerFigure;
use App\Data\Ledger\LedgerPeriod;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Ledger\LedgerEventType as E;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Support\Ledger\LedgerLines;
use App\Support\Money\Lyd;

/**
 * The ledger figures behind the store's share, in the viewer's own book (ADR 0006 §7–8): the store
 * reads its payable to Tayser and accrued share, Tayser its receivable from the store and unbilled
 * share. Tayser never reads the store's book, so the transfer figure exists only for the store.
 */
final readonly class ShareBookFigures
{
    public function __construct(public Merchant $merchant, public TayserOrganization $tayser, public bool $merchantView) {}

    /**
     * Invoiced and not yet paid (the payable, or the receivable).
     */
    public function owed(?LedgerPeriod $period = null): LedgerFigure
    {
        return $this->merchantView
            ? new LedgerFigure($this->merchant, [A::TayserSharePayable], $period ?? new LedgerPeriod, $this->tayser)
            : new LedgerFigure($this->tayser, [A::ReceivableFromMerchants], $period ?? new LedgerPeriod, $this->merchant);
    }

    /**
     * Accrued and not invoiced yet.
     */
    public function unbilled(): LedgerFigure
    {
        return $this->merchantView
            ? new LedgerFigure($this->merchant, [A::AccruedTayserShare], new LedgerPeriod, $this->tayser)
            : new LedgerFigure($this->tayser, [A::UnbilledShareReceivable], new LedgerPeriod, $this->merchant);
    }

    public function invoiced(LedgerPeriod $period): LedgerFigure
    {
        $owed = $this->owed($period);

        return new LedgerFigure($owed->book, $owed->accounts, $period, $owed->counterparty, [E::InvoiceIssued]);
    }

    /**
     * The bank's transfers into the store's account in a period (the store's book only).
     */
    public function transfers(LedgerPeriod $period): ?LedgerFigure
    {
        return $this->merchantView ? new LedgerFigure($this->merchant, [A::MerchantBankAccount], $period, null, [E::TransferToMerchant]) : null;
    }

    /**
     * A liability's balance (credit − debit) in the store's book, an asset's (debit − credit) in Tayser's.
     */
    public function balance(LedgerFigure $figure): Lyd
    {
        $totals = LedgerLines::totals($figure);
        $liability = $this->merchantView && $figure->accounts !== [A::MerchantBankAccount];

        return Lyd::ofDirham($liability ? $totals['credit'] - $totals['debit'] : $totals['debit'] - $totals['credit']);
    }
}
