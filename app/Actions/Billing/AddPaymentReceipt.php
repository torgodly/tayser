<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingAlert;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Billing\BillingRefused;
use App\Models\MerchantPayment;
use App\Models\User;
use App\States\Billing\NotFound;
use App\States\Billing\PendingVerification;
use App\Support\Billing\BillingAudit;
use App\Support\Billing\BillingCalendar;
use App\Support\Billing\PaymentReceipts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The owner adds the receipt of a reported payment (MW-7.2 «رفع إيصال»), replacing an earlier one.
 * A payment finance could not find goes back to verification with a new one-business-day answer
 * date, and finance is told.
 */
class AddPaymentReceipt
{
    use AsAction;

    public function handle(User $owner, MerchantPayment $payment, UploadedFile $receipt): MerchantPayment
    {
        Gate::forUser($owner)->authorize('addReceipt', $payment);
        PaymentReceipts::validate($receipt);

        return DB::transaction(function () use ($owner, $payment, $receipt): MerchantPayment {
            $locked = MerchantPayment::query()->with('merchant')->lockForUpdate()->findOrFail($payment->id);
            $from = $locked->status;

            if (! $from instanceof PendingVerification && ! $from instanceof NotFound) {
                throw new BillingRefused(BillingRefusalReason::PaymentNotPending);
            }

            PaymentReceipts::attach($locked, $receipt);

            if ($from instanceof NotFound) {
                $locked->forceFill(['verify_by' => BillingCalendar::verifyBy(now())]);
                $locked->status->transitionTo(PendingVerification::class);
                NotifyFinanceTeam::run(BillingAlert::PaymentToVerify, [
                    'payment' => $locked->public_id, 'merchant' => $locked->merchant->trade_name, 'amount' => $locked->amount, 'reference' => $locked->reference,
                ]);
            }

            BillingAudit::record(AuditEvent::MerchantPaymentReceiptAdded, $owner, $locked, ['status' => $from->getValue()], ['status' => $locked->status->getValue()]);

            return $locked;
        });
    }
}
