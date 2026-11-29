<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Data\Billing\MonthlyShareRevenue;
use App\Data\Ledger\LedgerPeriod;
use App\Models\TayserInvoice;
use App\Models\User;
use App\States\Billing\Upcoming;
use App\Support\Billing\BillingCalendar;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser's monthly share revenue over a calendar year (R8.4 «إيراد الشهر»), from the invoices: one
 * row per month that has any, oldest first. One grouped query.
 */
class SummarizeMonthlyShareRevenue
{
    use AsAction;

    /**
     * @return list<MonthlyShareRevenue>
     */
    public function handle(User $actor, int $year): array
    {
        Gate::forUser($actor)->authorize('manageReceivables', TayserInvoice::class);

        $rows = TayserInvoice::query()->toBase()
            ->where('period_start', '>=', "{$year}-01-01")->where('period_start', '<', ($year + 1).'-01-01')
            ->selectRaw('period_start, sum(installment_share_amount) as installment, sum(cash_share_amount) as cash, sum(paid_amount) as paid')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as upcoming', [Upcoming::$name])
            ->groupBy('period_start')->orderBy('period_start')->get();

        return array_values($rows->map(fn (object $row): MonthlyShareRevenue => new MonthlyShareRevenue(
            month: BillingCalendar::monthOf(CarbonImmutable::parse(substr((string) $row->period_start, 0, 10), LedgerPeriod::businessTimezone())),
            installmentShare: Lyd::ofDirham((int) $row->installment),
            cashShare: Lyd::ofDirham((int) $row->cash),
            collected: Lyd::ofDirham((int) $row->paid),
            isProjection: (int) $row->upcoming > 0,
        ))->all());
    }
}
