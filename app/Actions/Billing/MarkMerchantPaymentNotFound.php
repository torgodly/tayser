<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingMessage;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Billing\BillingRefused;
use App\Models\MerchantPayment;
use App\Models\User;
use App\States\Billing\NotFound;
use App\States\Billing\PendingVerification;
use App\Support\Billing\BillingAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser finance could not find the transfer the owner reported (MW-7.2 «تعذّر التحقق من التحويل»):
 * the payment is marked not found with a note, nothing is posted, and the owner is asked to add the
 * receipt.
 */
class MarkMerchantPaymentNotFound
{
    use AsAction;

    public const int MAX_NOTE_LENGTH = 500;

    public function handle(User $actor, MerchantPayment $payment, string $note): MerchantPayment
    {
        Gate::forUser($actor)->authorize('verify', $payment);
        $note = trim($note);

        if ($note === '' || mb_strlen($note) > self::MAX_NOTE_LENGTH) {
            throw new BillingRefused(BillingRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $payment, $note): MerchantPayment {
            $locked = MerchantPayment::query()->with('merchant')->lockForUpdate()->findOrFail($payment->id);

            if (! $locked->status instanceof PendingVerification) {
                throw new BillingRefused(BillingRefusalReason::PaymentNotPending);
            }

            $locked->forceFill(['not_found_at' => now(), 'not_found_note' => $note]);
            $locked->recordedBy()->associate($actor);
            $locked->status->transitionTo(NotFound::class);

            BillingAudit::record(AuditEvent::MerchantPaymentNotFound, $actor, $locked, ['status' => PendingVerification::$name], ['status' => NotFound::$name], $note);
            NotifyBillingOwners::run($locked->merchant, BillingMessage::PaymentNotFound, [
                'amount' => $locked->amount()->format(), 'reference' => (string) $locked->reference,
            ], ['payment' => $locked->public_id]);

            return $locked;
        });
    }
}
