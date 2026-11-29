<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Data\Billing\MerchantPaymentDetails;
use App\Enums\Billing\BillingAlert;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Billing\BillingRefused;
use App\Models\MerchantPayment;
use App\Models\User;
use App\States\Billing\PendingVerification;
use App\Support\Billing\BillingAudit;
use App\Support\Billing\BillingCalendar;
use App\Support\Billing\PaymentReceipts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The owner reports paying an invoice (MW-7.2 «حوّل المبلغ… ثم أكّد هنا»): the transfer (or cheque,
 * or cash) with its reference, optionally with the receipt. It waits for Tayser finance to find the
 * money within one business day («نتحقق خلال يوم عمل»); nothing counts as paid until then. Finance is
 * notified.
 */
class ReportMerchantPayment
{
    use AsAction;

    public function handle(User $owner, MerchantPaymentDetails $details): MerchantPayment
    {
        Gate::forUser($owner)->authorize('report', [MerchantPayment::class, $details->merchant]);

        if ($details->invoice === null) {
            throw new BillingRefused(BillingRefusalReason::InvoiceNotOpen);
        }

        $details->validate();

        if ($details->receipt !== null) {
            PaymentReceipts::validate($details->receipt);
        }

        return DB::transaction(function () use ($owner, $details): MerchantPayment {
            $payment = new MerchantPayment([
                'amount' => $details->amount->dirham(),
                'method' => $details->method,
                'reference' => $details->trimmedReference(),
                'paid_on' => $details->paidOn->toDateString(),
            ]);
            $payment->forceFill(['status' => PendingVerification::class, 'verify_by' => BillingCalendar::verifyBy(now())]);
            $payment->merchant()->associate($details->merchant);
            $payment->invoice()->associate($details->invoice);
            $payment->submittedBy()->associate($owner)->save();

            if ($details->receipt !== null) {
                PaymentReceipts::attach($payment, $details->receipt);
            }

            BillingAudit::record(AuditEvent::MerchantPaymentReported, $owner, $payment, after: [
                'amount' => $payment->amount, 'method' => $payment->method->value, 'reference' => $payment->reference, 'invoice' => $details->invoice->reference,
            ]);
            NotifyFinanceTeam::run(BillingAlert::PaymentToVerify, [
                'payment' => $payment->public_id, 'merchant' => $details->merchant->trade_name, 'amount' => $payment->amount, 'reference' => $payment->reference,
            ]);

            return $payment;
        });
    }
}
