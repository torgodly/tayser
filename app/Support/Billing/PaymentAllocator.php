<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\MerchantPaymentAllocation;
use App\Models\TayserInvoice;
use App\States\Billing\Paid;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Spends a merchant's applied payments on its open invoices, oldest invoice first and oldest payment
 * first, the same order the share statement uses (ADR 0006 §6). Whatever no invoice needs stays as
 * the payment's credit for the next invoice. Runs inside the caller's transaction, after the caller
 * locked the merchant row; it locks the open invoices and the payments with credit in id order
 * (lock order: merchant → invoices → payments).
 */
final class PaymentAllocator
{
    /**
     * @return list<TayserInvoice> the invoices this run paid in full
     */
    public static function allocate(Merchant $merchant): array
    {
        $invoices = $merchant->tayserInvoices()->open()->orderBy('id')->lockForUpdate()->get()->sortBy([['period_start', 'asc'], ['id', 'asc']])->values();
        $payments = $merchant->merchantPayments()->withCredit()->orderBy('id')->lockForUpdate()->get()->sortBy([['applied_at', 'asc'], ['id', 'asc']])->values();
        $paid = [];

        foreach ($invoices as $invoice) {
            self::settle($invoice, $payments);

            if ($invoice->paid_amount === $invoice->total_amount) {
                $invoice->forceFill(['paid_at' => now()]);
                $invoice->status->transitionTo(Paid::class);
                $paid[] = $invoice;
            } else {
                $invoice->save();
            }
        }

        return $paid;
    }

    /**
     * @param  Collection<int, MerchantPayment>  $payments
     */
    private static function settle(TayserInvoice $invoice, Collection $payments): void
    {
        foreach ($payments as $payment) {
            $needed = $invoice->total_amount - $invoice->paid_amount;
            $free = $payment->amount - $payment->allocated_amount;

            if ($needed <= 0) {
                return;
            }

            if ($free <= 0) {
                continue;
            }

            $amount = min($needed, $free);
            $allocation = new MerchantPaymentAllocation(['amount' => $amount]);
            $allocation->payment()->associate($payment);
            $allocation->invoice()->associate($invoice)->save();

            $invoice->paid_amount += $amount;
            $payment->forceFill(['allocated_amount' => $payment->allocated_amount + $amount])->save();
        }

        if ($invoice->paid_amount > $invoice->total_amount) {
            throw new LogicException('An invoice cannot be paid beyond its total.');
        }
    }
}
