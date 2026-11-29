<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Data\LimitIncrease\LimitIncreaseListCriteria;
use App\Data\LimitIncrease\MerchantLimitIncreaseView;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\LimitIncreaseStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's limit-increase requests (MW-8.0): open ones first, those the store can act on
 * (waiting for the customer: remind or withdraw) before those waiting for the bank; then closed
 * ones, latest first. Branch-bound staff see their branch only. Eager-loaded for a fixed number of
 * queries per page.
 */
class ListMerchantLimitIncreaseRequests
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, MerchantLimitIncreaseView>
     */
    public function handle(User $actor, LimitIncreaseListCriteria $criteria = new LimitIncreaseListCriteria): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewStoreRequests', LimitIncreaseRequest::class);
        $term = $criteria->searchTerm();

        return LimitIncreaseRequest::query()
            ->with(['customer', 'branch', 'requestedBy', 'source'])
            ->where('merchant_id', $actor->organization_id)
            ->when($actor->branch_id !== null, fn (Builder $query) => $query->where('branch_id', $actor->branch_id))
            ->when($criteria->status !== null, fn (Builder $query) => $query->where('status', $criteria->status))
            ->when($criteria->open === true, fn (Builder $query) => $query->whereIn('status', LimitIncreaseStatus::openValues()))
            ->when($criteria->open === false, fn (Builder $query) => $query->whereNotIn('status', LimitIncreaseStatus::openValues()))
            ->when($term !== null, fn (Builder $query) => $query->matching((string) $term))
            ->orderByRaw("case status when 'awaiting_customer' then 0 when 'awaiting_bank_manager' then 1 when 'at_bank' then 2 else 3 end")
            ->orderByDesc('closed_at')
            ->orderByDesc('id')
            ->paginate($criteria->perPage)
            ->through(fn (LimitIncreaseRequest $request): MerchantLimitIncreaseView => MerchantLimitIncreaseView::row($request));
    }
}
