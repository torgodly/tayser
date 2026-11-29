<?php

declare(strict_types=1);

namespace App\Enums\Billing;

/**
 * What a finance export holds (MW-7.6, A-7.3): the share invoices, the payments, or the ledger
 * lines of the share account (the merchant's payable, Tayser's receivable from merchants).
 */
enum FinanceExportType: string
{
    case Invoices = 'invoices';
    case Payments = 'payments';
    case Ledger = 'ledger';

    public function label(?string $locale = null): string
    {
        return __('billing.enums.finance_export_type.'.$this->value, [], $locale);
    }
}
