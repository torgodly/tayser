<?php

declare(strict_types=1);

namespace App\Enums\Billing;

/**
 * What staff are told about Tayser's share: the owner about invoices, reminders, payments,
 * auto-debit and installment selling; Tayser finance about payments to verify or match and stores
 * to suspend (GS8-03, GS8-04, GS8-05).
 */
enum BillingAlert: string
{
    case InvoiceIssued = 'invoice_issued';
    case InvoiceReminder = 'invoice_reminder';
    case PaymentRecorded = 'payment_recorded';
    case PaymentNotFound = 'payment_not_found';
    case PaymentToVerify = 'payment_to_verify';
    case PaymentToMatch = 'payment_to_match';
    case SuspensionSuggested = 'suspension_suggested';
    case InstallmentSellingSuspended = 'installment_selling_suspended';
    case InstallmentSellingRestored = 'installment_selling_restored';
    case AutoDebitEnabled = 'auto_debit_enabled';
    case AutoDebitStopped = 'auto_debit_stopped';
    case AutoDebitFailed = 'auto_debit_failed';

    public function label(?string $locale = null): string
    {
        return __('billing.enums.billing_alert.'.$this->value, [], $locale);
    }
}
