<?php

declare(strict_types=1);

namespace App\Enums\Ledger;

/**
 * The money events that post journal entries (ADR 0002 §8, rules.md R8.1). A book holds at most
 * one entry per event type, source and idempotency key.
 */
enum LedgerEventType: string
{
    case Sale = 'sale';
    case Delivery = 'delivery';
    case InstallmentDeducted = 'installment_deducted';
    case DeductionFailed = 'deduction_failed';
    case TransferToMerchant = 'transfer_to_merchant';
    case ShareAccrued = 'share_accrued';
    case InvoiceIssued = 'invoice_issued';
    case MerchantPaymentRecorded = 'merchant_payment_recorded';
    case CashCollected = 'cash_collected';
    case CashHandedToBranch = 'cash_handed_to_branch';
    case DriverCashSettled = 'driver_cash_settled';
    case ManualAdjustment = 'manual_adjustment';
    case Reversal = 'reversal';

    public function label(): string
    {
        return __("ledger.events.{$this->value}");
    }

    /**
     * The memo stored on automatic entries: the event's Arabic name, as the books are kept in Arabic.
     */
    public function memo(): string
    {
        return __("ledger.events.{$this->value}", locale: 'ar');
    }
}
