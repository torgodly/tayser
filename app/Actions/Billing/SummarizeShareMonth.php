<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Data\Billing\ShareMonthSummary;
use App\Models\TayserInvoice;
use App\Models\User;
use App\States\Billing\Overdue;
use App\States\Billing\Paid;
use App\Support\Billing\BillingCalendar;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The month's share across stores for Tayser finance (A-7.0 «حصة نوفمبر 74,010.00 (من 128 محل)»,
 * A7-01): invoiced share, paid, remaining and overdue invoices. One aggregate query.
 */
class SummarizeShareMonth
{
    use AsAction;

    public function handle(User $actor, CarbonImmutable $month): ShareMonthSummary
    {
        Gate::forUser($actor)->authorize('manageReceivables', TayserInvoice::class);
        $period = BillingCalendar::monthOf($month);

        $row = TayserInvoice::query()->whereDate('period_start', $period->toDateString())->toBase()
            ->selectRaw('coalesce(sum(total_amount), 0) as share, count(*) as merchants, coalesce(sum(paid_amount), 0) as paid')
            ->selectRaw('coalesce(sum(case when status = ? then 1 else 0 end), 0) as paid_merchants', [Paid::$name])
            ->selectRaw('coalesce(sum(case when status = ? then 1 else 0 end), 0) as overdue', [Overdue::$name])
            ->first();
        $merchants = (int) ($row->merchants ?? 0);
        $paidMerchants = (int) ($row->paid_merchants ?? 0);

        return new ShareMonthSummary(
            month: $period,
            share: Lyd::ofDirham((int) ($row->share ?? 0)),
            merchants: $merchants,
            paid: Lyd::ofDirham((int) ($row->paid ?? 0)),
            paidMerchants: $paidMerchants,
            openMerchants: $merchants - $paidMerchants,
            overdueInvoices: (int) ($row->overdue ?? 0),
        );
    }
}
