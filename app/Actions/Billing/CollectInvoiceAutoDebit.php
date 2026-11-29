<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Contracts\Billing\AutoDebitGateway;
use App\Data\Billing\AutoDebitInstruction;
use App\Data\Billing\AutoDebitResult;
use App\Enums\Billing\BillingMessage;
use App\Enums\Billing\PaymentMethod;
use App\Enums\Governance\AuditEvent;
use App\Models\AutoDebitMandate;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\TayserInvoice;
use App\States\Billing\Verified;
use App\Support\Billing\BillingAudit;
use App\Support\Billing\BillingCalendar;
use App\Support\Billing\PaymentApplication;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Debits one due invoice through the store's active mandate (MW-7.2, GS8-05), at most once: the
 * attempt is marked before the bank is called (outside any transaction), so a crash never debits
 * twice. A taken debit becomes a verified auto-debit payment, applied at once; a declined one is
 * texted to the owner, who pays by transfer instead.
 */
class CollectInvoiceAutoDebit
{
    use AsAction;

    public function __construct(private readonly AutoDebitGateway $gateway) {}

    public function handle(TayserInvoice $invoice, ?CarbonImmutable $now = null): ?MerchantPayment
    {
        $claimed = $this->claim($invoice, BillingCalendar::today($now));

        if ($claimed === null) {
            return null;
        }

        [$locked, $mandate] = $claimed;
        $result = $this->gateway->debit(new AutoDebitInstruction($mandate->bank, $locked->merchant, $locked->reference, $locked->remaining()));

        return $result->succeeded ? $this->record($locked, $result) : $this->declined($locked, $result);
    }

    /**
     * @return array{TayserInvoice, AutoDebitMandate}|null
     */
    private function claim(TayserInvoice $invoice, CarbonImmutable $today): ?array
    {
        return DB::transaction(function () use ($invoice, $today): ?array {
            $locked = TayserInvoice::query()->with('merchant')->lockForUpdate()->findOrFail($invoice->id);
            $mandate = $locked->merchant->activeAutoDebitMandate()->with('bank')->first();
            $due = $locked->isOpen() && $locked->auto_debit_attempted_at === null
                && $locked->auto_debit_on !== null && $locked->auto_debit_on->toDateString() <= $today->toDateString();

            if (! $due || $mandate === null) {
                return null;
            }

            $locked->forceFill(['auto_debit_attempted_at' => now()])->save();

            return [$locked, $mandate];
        });
    }

    private function record(TayserInvoice $invoice, AutoDebitResult $result): MerchantPayment
    {
        return DB::transaction(function () use ($invoice, $result): MerchantPayment {
            $merchant = Merchant::query()->lockForUpdate()->findOrFail($invoice->merchant_id);
            $payment = new MerchantPayment([
                'amount' => $invoice->remaining()->dirham(),
                'method' => PaymentMethod::AutoDebit,
                'reference' => $result->reference,
                'paid_on' => BillingCalendar::today()->toDateString(),
                'idempotency_key' => 'auto_debit:'.$invoice->public_id,
            ]);
            $payment->forceFill(['status' => Verified::class, 'verified_at' => now()]);
            $payment->merchant()->associate($merchant);
            $payment->invoice()->associate($invoice)->save();
            PaymentApplication::apply($merchant, $payment, null);

            BillingAudit::record(AuditEvent::AutoDebitCollected, null, $payment, after: ['invoice' => $invoice->reference, 'amount' => $payment->amount, 'reference' => $result->reference]);
            NotifyBillingOwners::run($merchant, BillingMessage::PaymentRecorded, [
                'amount' => $payment->amount()->format(), 'reference' => (string) $payment->reference,
            ], ['payment' => $payment->public_id]);

            return $payment;
        });
    }

    private function declined(TayserInvoice $invoice, AutoDebitResult $result): null
    {
        NotifyBillingOwners::run($invoice->merchant, BillingMessage::AutoDebitFailed, [
            'reference' => $invoice->reference, 'amount' => $invoice->remaining()->format(),
        ], ['invoice' => $invoice->public_id, 'reason' => $result->declineReason]);

        return null;
    }
}
