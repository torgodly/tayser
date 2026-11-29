<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\States\Billing\Upcoming;
use App\Support\Billing\BillingCalendar;
use App\Support\Billing\InvoiceDrafting;
use App\Support\Billing\InvoiceRows;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Keeps the running month's invoice as an upcoming projection (MW-7.0 «تصدر 1 ديسمبر»): numbered
 * once, its lines refreshed from what was collected so far, removed again when nothing is left to
 * bill. It bills nothing and posts nothing; IssueTayserInvoice does that after the month ends.
 */
class PrepareUpcomingInvoice
{
    use AsAction;

    public function __construct(private readonly BillingCalendar $calendar) {}

    public function handle(Merchant $merchant, ?CarbonImmutable $now = null): ?TayserInvoice
    {
        $period = BillingCalendar::monthOf(BillingCalendar::today($now));

        return DB::transaction(function () use ($merchant, $period): ?TayserInvoice {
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

            $invoice ??= InvoiceRows::start($locked, $period, $this->calendar);
            InvoiceRows::fill($invoice, $draft)->save();

            return $invoice;
        });
    }
}
