<?php

declare(strict_types=1);

namespace App\Data\Ledger\Events;

use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tayser's monthly share invoice: the accruals it bills at full dirham precision and the invoiced
 * total after each line was rounded once; the difference goes to the rounding accounts.
 */
final readonly class InvoiceEvent
{
    public function __construct(
        public Merchant $merchant,
        public TayserOrganization $tayser,
        public Model $invoice,
        public Lyd $accruedTotal,
        public Lyd $invoicedTotal,
        public CarbonImmutable $at,
    ) {}
}
