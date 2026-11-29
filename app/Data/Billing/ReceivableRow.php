<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Enums\Ledger\AgingBucket;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Support\Money\Lyd;

/**
 * One store in Tayser's receivables (A-7.0, R8.4 «أعمار الديون»): what its open invoices ask for,
 * what was paid on them, the remainder not yet due, and the overdue remainder by days past the due
 * date. `oldest` is its oldest open invoice.
 */
final readonly class ReceivableRow
{
    /**
     * @param  array<string, Lyd>  $aging  overdue remainder per AgingBucket value
     */
    public function __construct(
        public Merchant $merchant,
        public Lyd $due,
        public Lyd $paid,
        public Lyd $notYetDue,
        public array $aging,
        public ?TayserInvoice $oldest,
        public int $daysOverdue,
    ) {}

    public function remaining(): Lyd
    {
        return $this->due->minus($this->paid);
    }

    public function overdue(): Lyd
    {
        return Lyd::sum(...array_values($this->aging));
    }

    public function inBucket(AgingBucket $bucket): Lyd
    {
        return $this->aging[$bucket->value] ?? Lyd::zero();
    }
}
