<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Data\Billing\MerchantPaymentDetails;
use App\Enums\Billing\BillingMessage;
use App\Enums\Governance\AuditEvent;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\User;
use App\States\Billing\Verified;
use App\Support\Billing\BillingAudit;
use App\Support\Billing\PaymentApplication;
use App\Support\Billing\PaymentReceipts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser finance records a payment it received (rules.md R5.5, A-7.1 «تسجيل دفعة»): amount, date,
 * method, reference and an optional receipt. It is verified at once. Naming an invoice applies it
 * (posted to both books, allocated oldest first); without an invoice number it waits unapplied for
 * finance to match it (GS8-05, A-7.2). The owner is notified either way.
 */
class RecordMerchantPayment
{
    use AsAction;

    public function handle(User $actor, MerchantPaymentDetails $details): MerchantPayment
    {
        Gate::forUser($actor)->authorize('record', [MerchantPayment::class, $details->merchant]);
        $details->validate();

        if ($details->receipt !== null) {
            PaymentReceipts::validate($details->receipt);
        }

        $payment = DB::transaction(function () use ($actor, $details): MerchantPayment {
            $merchant = Merchant::query()->lockForUpdate()->findOrFail($details->merchant->id);
            $payment = $this->store($actor, $merchant, $details);

            if ($details->invoice !== null) {
                PaymentApplication::apply($merchant, $payment, $actor);
            }

            BillingAudit::record(AuditEvent::MerchantPaymentRecorded, $actor, $payment, after: [
                'amount' => $payment->amount, 'method' => $payment->method->value, 'reference' => $payment->reference,
                'invoice' => $details->invoice?->reference, 'applied' => $payment->isApplied(),
            ]);
            $this->notify($merchant, $payment);

            return $payment;
        });

        return $payment->refresh();
    }

    private function store(User $actor, Merchant $merchant, MerchantPaymentDetails $details): MerchantPayment
    {
        $payment = new MerchantPayment([
            'amount' => $details->amount->dirham(),
            'method' => $details->method,
            'reference' => $details->trimmedReference(),
            'paid_on' => $details->paidOn->toDateString(),
        ]);
        $payment->forceFill(['status' => Verified::class, 'verified_at' => now()]);
        $payment->merchant()->associate($merchant);
        $payment->invoice()->associate($details->invoice);
        $payment->recordedBy()->associate($actor)->save();

        if ($details->receipt !== null) {
            PaymentReceipts::attach($payment, $details->receipt);
        }

        return $payment;
    }

    private function notify(Merchant $merchant, MerchantPayment $payment): void
    {
        NotifyBillingOwners::run($merchant, BillingMessage::PaymentRecorded, [
            'amount' => $payment->amount()->format(),
            'reference' => (string) $payment->reference,
        ], ['payment' => $payment->public_id]);
    }
}
