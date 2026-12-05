<?php

declare(strict_types=1);

namespace App\Actions\Plans;

use App\Data\Deductions\CollectionPage;
use App\Data\Plans\InstallmentListFilter;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\User;
use App\States\Plans\InstallmentStatus\Failed;
use App\States\Plans\InstallmentStatus\InstallmentStatus;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use App\States\Plans\InstallmentStatus\Retrying;
use App\Support\Deductions\DeductionCalendar;
use App\Support\Deductions\InstallmentTally;
use App\Support\Deductions\MerchantInstallmentPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's installments of a month (MW-6.0): the KPIs (expected, collected, second attempt,
 * moved to the end of the plan) and a page of installments, those needing follow-up first, then
 * the rest; narrowed by a KPI tab, the branch and pickup or delivery, and searchable by order number
 * or customer name. A manual bank's results show as awaiting the bank (MW-6.4). Branch-bound staff
 * see their branch only. The KPIs follow the branch and «الاستلام», not the tab or the search. No
 * salary or limit is shown.
 */
class ListMerchantInstallments
{
    use AsAction;

    /** Failed, retrying or moved installments, and the open ones of a customer who moved their salary, come first. */
    private const string FOLLOW_UP_FIRST = 'case when installments.status in (?, ?, ?) or (installments.status not in (?, ?) and exists ('
        .'select 1 from installment_plans as followed_plan inner join customers as followed_customer on followed_customer.id = followed_plan.customer_id '
        .'where followed_plan.id = installments.installment_plan_id and followed_customer.salary_transferred_at is not null)) then 0 else 1 end';

    public function handle(User $actor, Merchant $merchant, InstallmentListFilter $filter): CollectionPage
    {
        Gate::forUser($actor)->authorize('viewMerchant', [InstallmentPlan::class, $merchant]);
        $month = DeductionCalendar::month($filter->month);

        $ofMonth = Installment::query()->ofMerchantMonth($merchant, $filter, $actor->branch_id);
        $tally = InstallmentTally::of($ofMonth);

        $items = (clone $ofMonth)->matching($filter->search)
            ->when($filter->statuses() !== null, fn (Builder $query) => $query->whereIn('status', $filter->statuses() ?? []))
            ->with(['plan.customer', 'plan.order.items', 'plan.bank', 'movedTo'])
            ->orderByRaw(self::FOLLOW_UP_FIRST, [Retrying::$name, Failed::$name, MovedToEnd::$name, ...InstallmentStatus::collectedValues()])->orderBy('id')
            ->paginate(min(max($filter->perPage, 1), 100))
            ->through(fn (Installment $installment): array => MerchantInstallmentPresenter::row($installment));

        return new CollectionPage([
            'month' => $month->format('Y-m'),
            'expected' => $tally->figure(),
            'collected' => $tally->figure(InstallmentStatus::collectedValues()),
            'second_attempt' => $tally->figure([Retrying::$name]),
            'moved_to_end' => $tally->figure([MovedToEnd::$name]),
            'awaiting_bank' => $tally->figure([PendingBankConfirmation::$name]),
        ], $items);
    }
}
