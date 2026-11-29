<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Data\Billing\MerchantDuesSummary;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\User;
use App\States\Billing\Overdue;
use App\States\Billing\Paid;
use App\Support\Billing\BillingCalendar;
use App\Support\Billing\InvoiceDrafting;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's dues at a glance (MW-7.0 KPIs, A-7.1): the running month so far, the open invoices'
 * due, paid and remaining, the overdue part, and this year's payments. For the owner and Tayser
 * finance; a fixed number of queries.
 */
class SummarizeMerchantDues
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, ?CarbonImmutable $now = null): MerchantDuesSummary
    {
        Gate::forUser($actor)->authorize('viewAny', [TayserInvoice::class, $merchant]);

        $today = BillingCalendar::today($now);
        $month = BillingCalendar::monthOf($today);
        $open = $merchant->tayserInvoices()->open()->toBase()
            ->selectRaw('coalesce(sum(total_amount), 0) as due, coalesce(sum(paid_amount), 0) as paid')
            ->selectRaw('coalesce(sum(case when status = ? then total_amount - paid_amount else 0 end), 0) as overdue', [Overdue::$name])
            ->selectRaw('coalesce(sum(case when status = ? then 1 else 0 end), 0) as overdue_count', [Overdue::$name])
            ->first();
        $year = $today->startOfYear()->utc();
        $paidThisYear = (int) $merchant->merchantPayments()->whereNotNull('applied_at')->where('applied_at', '>=', $year)->sum('amount');
        $invoicesPaid = $merchant->tayserInvoices()->whereState('status', Paid::class)->where('paid_at', '>=', $year)->count();

        return new MerchantDuesSummary(
            upcomingMonth: $month,
            upcoming: InvoiceDrafting::draft($merchant, $month)->total(),
            upcomingIssuedOn: BillingCalendar::issuedOn($month),
            due: Lyd::ofDirham((int) ($open->due ?? 0)),
            paid: Lyd::ofDirham((int) ($open->paid ?? 0)),
            overdue: Lyd::ofDirham((int) ($open->overdue ?? 0)),
            overdueInvoices: (int) ($open->overdue_count ?? 0),
            paidThisYear: Lyd::ofDirham($paidThisYear),
            invoicesPaidThisYear: $invoicesPaid,
            autoDebitActive: $merchant->activeAutoDebitMandate()->exists(),
        );
    }
}
