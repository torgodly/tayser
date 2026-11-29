<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * The KPIs on top of the store's Tayser dues (MW-7.0): the running month's share so far (issued on
 * the 1st of next month), what the issued invoices still open ask for (due, paid, remaining), the
 * overdue part, what was paid this calendar year and over how many invoices, and whether the
 * auto-debit pays them.
 */
final readonly class MerchantDuesSummary
{
    public function __construct(
        public CarbonImmutable $upcomingMonth,
        public Lyd $upcoming,
        public CarbonImmutable $upcomingIssuedOn,
        public Lyd $due,
        public Lyd $paid,
        public Lyd $overdue,
        public int $overdueInvoices,
        public Lyd $paidThisYear,
        public int $invoicesPaidThisYear,
        public bool $autoDebitActive,
    ) {}

    public function remaining(): Lyd
    {
        return $this->due->minus($this->paid);
    }

    /**
     * «لا مستحق»: nothing collected this month and nothing open.
     */
    public function hasNoDues(): bool
    {
        return $this->upcoming->isZero() && $this->due->isZero();
    }
}
