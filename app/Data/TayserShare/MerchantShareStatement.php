<?php

declare(strict_types=1);

namespace App\Data\TayserShare;

use App\Data\Ledger\LedgerFigure;
use App\Models\Merchant;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * The monthly Tayser-share statement both the merchant and Tayser see (rules.md R5.4): due this
 * month, paid, remaining, and what is still unpaid from earlier months. Payments settle the oldest
 * month first; a payment beyond every charge is an unapplied credit. `dueFigure` and `paidFigure`
 * name the viewer's journal lines behind those numbers.
 */
final readonly class MerchantShareStatement
{
    public function __construct(
        public Merchant $merchant,
        public CarbonImmutable $month,
        public ShareChargeMonth $charges,
        public Lyd $paid,
        public Lyd $overdueFromPreviousMonths,
        public Lyd $unappliedCredit,
        public LedgerFigure $dueFigure,
        public LedgerFigure $paidFigure,
    ) {}

    public function due(): Lyd
    {
        return $this->charges->total();
    }

    public function remaining(): Lyd
    {
        return $this->due()->minus($this->paid);
    }

    public function totalOutstanding(): Lyd
    {
        return $this->remaining()->plus($this->overdueFromPreviousMonths);
    }

    public function hasNoDues(): bool
    {
        return $this->due()->isZero() && $this->overdueFromPreviousMonths->isZero();
    }
}
