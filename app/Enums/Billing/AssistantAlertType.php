<?php

declare(strict_types=1);

namespace App\Enums\Billing;

/**
 * What the accounting assistant warns about (rules.md R8.5, MW-7.5): the books disagreeing with
 * the invoices or the accruals, the bank's transfers disagreeing with the collected installments,
 * overdue invoices, and payments waiting for finance.
 */
enum AssistantAlertType: string
{
    case ReceivableMismatch = 'receivable_mismatch';
    case UnbilledMismatch = 'unbilled_mismatch';
    case TransfersMismatch = 'transfers_mismatch';
    case InvoiceOverdue = 'invoice_overdue';
    case PaymentVerificationLate = 'payment_verification_late';
    case PaymentUnapplied = 'payment_unapplied';

    public function label(?string $locale = null): string
    {
        return __('billing.enums.assistant_alert_type.'.$this->value, [], $locale);
    }

    public function isReconciliation(): bool
    {
        return in_array($this, [self::ReceivableMismatch, self::UnbilledMismatch, self::TransfersMismatch], true);
    }
}
