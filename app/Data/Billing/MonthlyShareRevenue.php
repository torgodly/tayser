<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * Tayser's share revenue of one month (R8.4 «إيراد الشهر»), as invoiced: installment and cash
 * shares, their total and what was collected on it. A month still running reads its upcoming
 * invoices (`isProjection`).
 */
final readonly class MonthlyShareRevenue
{
    public function __construct(
        public CarbonImmutable $month,
        public Lyd $installmentShare,
        public Lyd $cashShare,
        public Lyd $collected,
        public bool $isProjection,
    ) {}

    public function total(): Lyd
    {
        return $this->installmentShare->plus($this->cashShare);
    }
}
