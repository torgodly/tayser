<?php

declare(strict_types=1);

namespace App\Enums\Billing;

/**
 * The month-close checklist of Tayser's share for one store (rules.md R8.5 «قائمة مهام إقفال الشهر»).
 */
enum MonthCloseTaskType: string
{
    case InvoiceIssued = 'invoice_issued';
    case PaymentsVerified = 'payments_verified';
    case PaymentsMatched = 'payments_matched';
    case InvoiceSettled = 'invoice_settled';
    case BooksReconciled = 'books_reconciled';

    public function label(?string $locale = null): string
    {
        return __('billing.enums.month_close_task_type.'.$this->value, [], $locale);
    }
}
