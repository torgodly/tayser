<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Models\Bank;
use App\Models\Merchant;
use App\Support\Money\Lyd;

/**
 * One debit the bank is asked to make: the amount still due on the invoice, from the store whose
 * transfer account the bank holds, with the invoice reference as the bank-side reference.
 */
final readonly class AutoDebitInstruction
{
    public function __construct(
        public Bank $bank,
        public Merchant $merchant,
        public string $invoiceReference,
        public Lyd $amount,
    ) {}
}
