<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Ledger\PostLedgerEvent;
use App\Data\Billing\InvoiceDraft;
use App\Data\Ledger\Events\InvoiceEvent;
use App\Enums\Billing\BillingMessage;
use App\Enums\Governance\AuditEvent;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\TayserOrganization;
use App\States\Billing\Issued;
use App\States\Billing\Paid;
use App\States\Billing\Upcoming;
use App\Support\Billing\BillingAudit;
use App\Support\Billing\BillingCalendar;
use App\Support\Billing\InvoiceDrafting;
use App\Support\Billing\InvoiceRows;
use App\Support\Billing\PaymentApplication;
use App\Support\Ledger\LedgerPostings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Issues a merchant's share invoice for a month that has ended (rules.md §5, ADR 0002 §6): it bills
 * every accrual not reversed or billed yet, each line rounded once, posts «invoice issued» in both
 * books (the rounding residue to the rounding accounts), spends the merchant's credit on it, and
 * texts the owner (with the debit date under auto-debit). Idempotent: an issued invoice is
 * returned as it is, and a month with nothing to bill issues nothing.
 */
class IssueTayserInvoice
{
    use AsAction;

    public function __construct(private readonly BillingCalendar $calendar) {}

    public function handle(Merchant $merchant, CarbonImmutable $month, ?CarbonImmutable $now = null): ?TayserInvoice
    {
        $period = BillingCalendar::monthOf($month);
        $today = BillingCalendar::today($now);

        if (! $period->lessThan(BillingCalendar::monthOf($today))) {
            throw new InvalidArgumentException('Only a month that has ended can be invoiced.');
        }

        return DB::transaction(function () use ($merchant, $period, $today): ?TayserInvoice {
            $locked = Merchant::query()->lockForUpdate()->findOrFail($merchant->id);
            $invoice = InvoiceRows::locked($locked, $period);

            if ($invoice !== null && ! $invoice->status instanceof Upcoming) {
                return $invoice;
            }

            $draft = InvoiceDrafting::draft($locked, $period);

            if ($draft->isEmpty()) {
                $invoice?->delete();

                return null;
            }

            return $this->issue($locked, $invoice ?? InvoiceRows::start($locked, $period, $this->calendar), $draft, $today);
        });
    }

    private function issue(Merchant $merchant, TayserInvoice $invoice, InvoiceDraft $draft, CarbonImmutable $today): TayserInvoice
    {
        $mandate = $merchant->activeAutoDebitMandate()->first();
        InvoiceRows::fill($invoice, $draft)->forceFill([
            'issued_on' => $today->toDateString(),
            'issued_at' => now(),
            'auto_debit_on' => $mandate === null ? null : BillingCalendar::autoDebitOn($today)->toDateString(),
        ])->save();
        $invoice->status->transitionTo(Issued::class);
        $invoice->accruals()->attach($draft->accrualIds, ['created_at' => now()]);

        PostLedgerEvent::run(LedgerPostings::invoiceIssued(new InvoiceEvent(
            $merchant, TayserOrganization::current(), $invoice, $draft->accruedTotal(), $draft->total(), CarbonImmutable::now(),
        )));

        if ($invoice->total_amount === 0) {
            $invoice->forceFill(['paid_at' => now()])->status->transitionTo(Paid::class);
        }

        PaymentApplication::settle($merchant, null);
        BillingAudit::record(AuditEvent::ShareInvoiceIssued, null, $invoice, after: [
            'reference' => $invoice->reference, 'total_amount' => $invoice->total_amount, 'accrued_amount' => $invoice->accrued_amount,
        ]);
        $this->notify($merchant, $invoice->refresh());

        return $invoice;
    }

    private function notify(Merchant $merchant, TayserInvoice $invoice): void
    {
        $replace = ['reference' => $invoice->reference, 'amount' => $invoice->remaining()->format(), 'due_on' => $invoice->due_on->toDateString()];

        $invoice->auto_debit_on === null
            ? NotifyBillingOwners::run($merchant, BillingMessage::InvoiceIssued, $replace, ['invoice' => $invoice->public_id])
            : NotifyBillingOwners::run($merchant, BillingMessage::InvoiceIssuedWithAutoDebit, [...$replace, 'debit_on' => $invoice->auto_debit_on->toDateString()], ['invoice' => $invoice->public_id]);
    }
}
