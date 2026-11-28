<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * A book's trial balance (ميزان المراجعة) before `asOf`: every account's net debit or credit
 * balance. The two columns are always equal, because every entry balances.
 */
final readonly class TrialBalance
{
    /**
     * @param  list<TrialBalanceRow>  $rows
     */
    public function __construct(
        public Merchant|Bank|TayserOrganization $book,
        public CarbonImmutable $asOf,
        public array $rows,
    ) {}

    public function totalDebit(): Lyd
    {
        return Lyd::sum(...array_map(fn (TrialBalanceRow $row): Lyd => $row->debitBalance(), $this->rows));
    }

    public function totalCredit(): Lyd
    {
        return Lyd::sum(...array_map(fn (TrialBalanceRow $row): Lyd => $row->creditBalance(), $this->rows));
    }

    public function isBalanced(): bool
    {
        return $this->totalDebit()->equals($this->totalCredit());
    }
}
