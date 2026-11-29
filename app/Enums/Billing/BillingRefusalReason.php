<?php

declare(strict_types=1);

namespace App\Enums\Billing;

/**
 * Stable reason codes for refusing a share-billing step (MW7, A-7).
 */
enum BillingRefusalReason: string
{
    case InvoiceNotOpen = 'invoice_not_open';
    case InvoiceOfAnotherMerchant = 'invoice_of_another_merchant';
    case PaymentNotPending = 'payment_not_pending';
    case PaymentAlreadyApplied = 'payment_already_applied';
    case PaymentNotVerified = 'payment_not_verified';
    case ManualMethodOnly = 'manual_method_only';
    case ReferenceRequired = 'reference_required';
    case InvalidAmount = 'invalid_amount';
    case PaymentDateInFuture = 'payment_date_in_future';
    case InvalidReceipt = 'invalid_receipt';
    case NoteRequired = 'note_required';
    case NoTransferAccount = 'no_transfer_account';
    case AutoDebitAlreadyActive = 'auto_debit_already_active';
    case AutoDebitNotActive = 'auto_debit_not_active';
    case NotOverdueEnough = 'not_overdue_enough';
    case AlreadySuspended = 'already_suspended';
    case NotSuspended = 'not_suspended';
    case ShareLinkUnavailable = 'share_link_unavailable';
    case InvalidPeriod = 'invalid_period';

    public function message(): string
    {
        return __('billing.refusals.'.$this->value);
    }
}
