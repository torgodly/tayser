<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Models\LedgerAccount;
use App\Support\Money\Lyd;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of an account statement (كشف حساب): the balance brought forward, the period's
 * debits and credits, the closing balance, and each line with its running balance. Balances
 * are on the account's normal side. `periodFigure` traces the period's numbers to their lines.
 */
final readonly class AccountStatement
{
    /**
     * @param  LengthAwarePaginator<int, StatementLine>  $lines
     */
    public function __construct(
        public LedgerAccount $account,
        public LedgerPeriod $period,
        public Lyd $openingBalance,
        public Lyd $periodDebit,
        public Lyd $periodCredit,
        public Lyd $closingBalance,
        public LengthAwarePaginator $lines,
        public LedgerFigure $periodFigure,
    ) {}
}
