<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingMessage;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Billing\BillingRefused;
use App\Models\TayserInvoice;
use App\Models\User;
use App\Support\Billing\BillingAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Reminds the store's owner of an unpaid invoice (GS8-04 «التذكير يوصل للمالك», A-7.1 «إرسال
 * تذكير»): sent by Tayser finance, or by the dunning run when the invoice falls overdue (no actor).
 * Counted on the invoice with the time of the last one.
 */
class SendInvoiceReminder
{
    use AsAction;

    public function handle(?User $actor, TayserInvoice $invoice): TayserInvoice
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('remind', $invoice);
        }

        return DB::transaction(function () use ($actor, $invoice): TayserInvoice {
            $locked = TayserInvoice::query()->with('merchant')->lockForUpdate()->findOrFail($invoice->id);

            if (! $locked->isOpen()) {
                throw new BillingRefused(BillingRefusalReason::InvoiceNotOpen);
            }

            $locked->forceFill(['reminder_count' => $locked->reminder_count + 1, 'last_reminded_at' => now()])->save();

            BillingAudit::record(AuditEvent::ShareInvoiceReminderSent, $actor, $locked, after: ['reminder_count' => $locked->reminder_count]);
            NotifyBillingOwners::run($locked->merchant, BillingMessage::InvoiceReminder, [
                'reference' => $locked->reference,
                'amount' => $locked->remaining()->format(),
                'due_on' => $locked->due_on->toDateString(),
            ], ['invoice' => $locked->public_id]);

            return $locked;
        });
    }
}
