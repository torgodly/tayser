<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Models\JournalLine;
use App\Support\Money\Lyd;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * A figure resolved to its sources: the debit and credit totals of its journal lines and the
 * lines themselves (each with its entry and the entry's business source).
 */
final readonly class TracedFigure
{
    /**
     * @param  LengthAwarePaginator<int, JournalLine>  $lines
     */
    public function __construct(
        public LedgerFigure $figure,
        public Lyd $debit,
        public Lyd $credit,
        public LengthAwarePaginator $lines,
    ) {}

    /**
     * Debits minus credits: the figure's net movement.
     */
    public function net(): Lyd
    {
        return $this->debit->minus($this->credit);
    }
}
