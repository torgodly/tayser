<?php

declare(strict_types=1);

namespace App\Actions\Plans;

use App\Data\Deductions\CollectionPage;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\User;
use App\States\Plans\InstallmentStatus\Failed;
use App\States\Plans\InstallmentStatus\InstallmentStatus;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use App\States\Plans\InstallmentStatus\Retrying;
use App\Support\Database\ContainsText;
use App\Support\Deductions\CollectionPresenter;
use App\Support\Deductions\DeductionCalendar;
use App\Support\Deductions\InstallmentTally;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's installments of a month (MW-6.0): the KPIs (expected, collected, second attempt,
 * moved to the end of the plan) and a page of installments, those needing follow-up first, then
 * the rest; searchable by order number or customer name. A manual bank's results show as awaiting
 * the bank (MW-6.4). Branch-bound staff see their branch only. No salary or limit is shown.
 */
class ListMerchantInstallments
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, CarbonImmutable $month, ?string $search = null, int $perPage = 25): CollectionPage
    {
        Gate::forUser($actor)->authorize('viewMerchant', [InstallmentPlan::class, $merchant]);
        $month = DeductionCalendar::month($month);

        $ofMonth = Installment::query()->whereDate('due_month', $month->toDateString())
            ->whereHas('plan', fn (Builder $plan) => $plan->whereBelongsTo($merchant)
                ->when($actor->branch_id !== null, fn (Builder $scoped) => $scoped->whereHas('order', fn (Builder $order) => $order->where('branch_id', $actor->branch_id))));
        $tally = InstallmentTally::of($ofMonth);

        $items = $this->searched(clone $ofMonth, $search)->with(['plan.customer', 'plan.order', 'plan.merchant'])
            ->orderByRaw('case when status in (?, ?, ?) then 0 else 1 end', [Retrying::$name, Failed::$name, MovedToEnd::$name])->orderBy('id')
            ->paginate(min(max($perPage, 1), 100))
            ->through(fn (Installment $installment): array => CollectionPresenter::installment($installment, false));

        return new CollectionPage([
            'month' => $month->format('Y-m'),
            'expected' => $tally->figure(),
            'collected' => $tally->figure(InstallmentStatus::collectedValues()),
            'second_attempt' => $tally->figure([Retrying::$name]),
            'moved_to_end' => $tally->figure([MovedToEnd::$name]),
            'awaiting_bank' => $tally->figure([PendingBankConfirmation::$name]),
        ], $items);
    }

    /**
     * @param  Builder<Installment>  $installments
     * @return Builder<Installment>
     */
    private function searched(Builder $installments, ?string $search): Builder
    {
        $term = trim((string) $search);

        return $term === '' ? $installments : $installments->whereHas('plan', fn (Builder $plan) => $plan
            ->where(fn (Builder $match) => $match
                ->whereHas('order', fn (Builder $order) => ContainsText::where($order, 'reference', $term))
                ->orWhereHas('customer', fn (Builder $customer) => ContainsText::where($customer, 'name', $term))));
    }
}
