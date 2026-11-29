<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Billing\BillingRefused;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\TayserInvoice;
use App\Models\User;
use App\Support\Billing\BillingAudit;
use App\Support\Billing\PaymentApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser finance links a payment that came without an invoice number to an open invoice (GS8-05,
 * A-7.2 «ربط بفاتورة أكتوبر»). The link is recorded in the ledger in finance's name: the payment
 * is applied now, posted to both books and spent on the oldest open invoices (the share statement's
 * order), so the linked invoice is settled first only when it is the oldest.
 */
class MatchUnappliedPayment
{
    use AsAction;

    public function handle(User $actor, MerchantPayment $payment, TayserInvoice $invoice): MerchantPayment
    {
        Gate::forUser($actor)->authorize('match', $payment);

        if ($invoice->merchant_id !== $payment->merchant_id) {
            throw new BillingRefused(BillingRefusalReason::InvoiceOfAnotherMerchant);
        }

        return DB::transaction(function () use ($actor, $payment, $invoice): MerchantPayment {
            $merchant = Merchant::query()->lockForUpdate()->findOrFail($payment->merchant_id);
            $locked = MerchantPayment::query()->lockForUpdate()->findOrFail($payment->id);
            $target = TayserInvoice::query()->findOrFail($invoice->id);

            $refusal = match (true) {
                ! $locked->isVerified() => BillingRefusalReason::PaymentNotVerified,
                $locked->isApplied() => BillingRefusalReason::PaymentAlreadyApplied,
                ! $target->isOpen() => BillingRefusalReason::InvoiceNotOpen,
                default => null,
            };

            if ($refusal !== null) {
                throw new BillingRefused($refusal);
            }

            $locked->invoice()->associate($target)->save();
            PaymentApplication::apply($merchant, $locked, $actor);
            BillingAudit::record(AuditEvent::MerchantPaymentMatched, $actor, $locked, ['invoice' => null], ['invoice' => $target->reference, 'allocated_amount' => $locked->allocated_amount]);

            return $locked->refresh();
        });
    }
}
