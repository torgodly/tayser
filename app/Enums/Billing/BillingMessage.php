<?php

declare(strict_types=1);

namespace App\Enums\Billing;

/**
 * Text messages a store's owner receives about Tayser's share (GS8-03, GS8-04, GS8-05).
 */
enum BillingMessage: string
{
    case InvoiceIssued = 'invoice_issued';
    case InvoiceIssuedWithAutoDebit = 'invoice_issued_with_auto_debit';
    case InvoiceReminder = 'invoice_reminder';
    case PaymentRecorded = 'payment_recorded';
    case PaymentNotFound = 'payment_not_found';
    case InstallmentSellingSuspended = 'installment_selling_suspended';
    case InstallmentSellingRestored = 'installment_selling_restored';
    case AutoDebitEnabled = 'auto_debit_enabled';
    case AutoDebitStopped = 'auto_debit_stopped';
    case AutoDebitFailed = 'auto_debit_failed';

    /**
     * @param  array<string, string>  $replace
     */
    public function text(array $replace = [], ?string $locale = null): string
    {
        return __('billing.sms.'.$this->value, $replace, $locale);
    }

    public function alert(): BillingAlert
    {
        return match ($this) {
            self::InvoiceIssued, self::InvoiceIssuedWithAutoDebit => BillingAlert::InvoiceIssued,
            self::InvoiceReminder => BillingAlert::InvoiceReminder,
            self::PaymentRecorded => BillingAlert::PaymentRecorded,
            self::PaymentNotFound => BillingAlert::PaymentNotFound,
            self::InstallmentSellingSuspended => BillingAlert::InstallmentSellingSuspended,
            self::InstallmentSellingRestored => BillingAlert::InstallmentSellingRestored,
            self::AutoDebitEnabled => BillingAlert::AutoDebitEnabled,
            self::AutoDebitStopped => BillingAlert::AutoDebitStopped,
            self::AutoDebitFailed => BillingAlert::AutoDebitFailed,
        };
    }
}
