<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Models\MerchantPayment;
use App\Models\TayserInvoice;

/**
 * A payment received without an invoice number (A-7.2 «دفعة بدون فاتورة»), with the store's open
 * invoices and the suggested match: the open invoice whose remainder equals the amount, else the
 * oldest open invoice (the one the payment would settle first).
 */
final readonly class UnappliedPaymentRow
{
    /**
     * @param  list<TayserInvoice>  $openInvoices
     */
    public function __construct(
        public MerchantPayment $payment,
        public array $openInvoices,
        public ?TayserInvoice $suggested,
    ) {}
}
