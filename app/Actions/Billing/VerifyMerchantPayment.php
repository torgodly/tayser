<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingMessage;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Billing\BillingRefused;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\User;
use App\States\Billing\NotFound;
use App\States\Billing\PendingVerification;
use App\States\Billing\Verified;
use App\Support\Billing\BillingAudit;
use App\Support\Billing\PaymentApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser finance found the money the owner reported (MW-7.2, R5.5): the payment is verified and
 * applied, so «merchant payment recorded» is posted to both books and the amount settles the
 * oldest open invoices. A payment reported as not found can still be verified once it turns up.
 */
class VerifyMerchantPayment
{
    use AsAction;

    public function handle(User $actor, MerchantPayment $payment): MerchantPayment
    {
        Gate::forUser($actor)->authorize('verify', $payment);

        return DB::transaction(function () use ($actor, $payment): MerchantPayment {
            $merchant = Merchant::query()->lockForUpdate()->findOrFail($payment->merchant_id);
            $locked = MerchantPayment::query()->lockForUpdate()->findOrFail($payment->id);
            $from = $locked->status;

            if (! $from instanceof PendingVerification && ! $from instanceof NotFound) {
                throw new BillingRefused(BillingRefusalReason::PaymentNotPending);
            }

            $locked->forceFill(['verified_at' => now()]);
            $locked->recordedBy()->associate($actor);
            $locked->status->transitionTo(Verified::class);
            PaymentApplication::apply($merchant, $locked, $actor);

            BillingAudit::record(AuditEvent::MerchantPaymentVerified, $actor, $locked, ['status' => $from->getValue()], ['status' => Verified::$name, 'amount' => $locked->amount]);
            NotifyBillingOwners::run($merchant, BillingMessage::PaymentRecorded, [
                'amount' => $locked->amount()->format(), 'reference' => (string) $locked->reference,
            ], ['payment' => $locked->public_id]);

            return $locked->refresh();
        });
    }
}
