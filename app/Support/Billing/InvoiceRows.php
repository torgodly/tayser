<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Data\Billing\InvoiceDraft;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use Carbon\CarbonImmutable;

/**
 * Finds a merchant's invoice row for a month, or starts one with the month's next number
 * (INV-TS-YYYY-MM-####). The caller holds the merchant row lock, so two runs never number the same
 * merchant twice; the (period, sequence) unique index guards the numbering across merchants.
 */
final class InvoiceRows
{
    public static function locked(Merchant $merchant, CarbonImmutable $period): ?TayserInvoice
    {
        return $merchant->tayserInvoices()->whereDate('period_start', $period->toDateString())->lockForUpdate()->first();
    }

    public static function start(Merchant $merchant, CarbonImmutable $period, BillingCalendar $calendar): TayserInvoice
    {
        $sequence = (int) TayserInvoice::query()->whereDate('period_start', $period->toDateString())->max('sequence') + 1;

        $invoice = new TayserInvoice;
        $invoice->forceFill([
            'reference' => BillingCalendar::reference($period, $sequence),
            'period_start' => $period->toDateString(),
            'sequence' => $sequence,
            'issued_on' => BillingCalendar::issuedOn($period)->toDateString(),
            'due_on' => $calendar->dueOn($period)->toDateString(),
        ]);
        $invoice->merchant()->associate($merchant);

        return $invoice;
    }

    public static function fill(TayserInvoice $invoice, InvoiceDraft $draft): TayserInvoice
    {
        return $invoice->forceFill($draft->toAttributes());
    }
}
