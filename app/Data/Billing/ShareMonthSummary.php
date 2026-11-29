<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * Tayser's share for one month across stores (A-7.0 KPIs, A-1.0 finance dashboard): the invoiced
 * share and from how many stores, what was paid and by how many stores in full, what remains over
 * how many stores, and how many invoices are overdue. A month still running reads its upcoming
 * invoices.
 */
final readonly class ShareMonthSummary
{
    public function __construct(
        public CarbonImmutable $month,
        public Lyd $share,
        public int $merchants,
        public Lyd $paid,
        public int $paidMerchants,
        public int $openMerchants,
        public int $overdueInvoices,
    ) {}

    public function remaining(): Lyd
    {
        return $this->share->minus($this->paid);
    }
}
