<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Data\LimitIncrease\BankLimitIncreaseRow;
use App\Data\LimitIncrease\LimitIncreaseListCriteria;
use App\Enums\Identity\Portal;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\LimitIncreaseStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank's limit-increase queue (B-4.0): requests the customer consented to, open ones closest to
 * the 48-hour deadline first, then decided ones, latest first; filtered by status tab, open or
 * closed, and reference or customer name. Tayser watches every bank's queue. Eager-loaded for a
 * fixed number of queries per page.
 */
class ListBankLimitIncreaseRequests
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, BankLimitIncreaseRow>
     */
    public function handle(User $actor, LimitIncreaseListCriteria $criteria = new LimitIncreaseListCriteria): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewBankQueue', LimitIncreaseRequest::class);
        $term = $criteria->searchTerm();
        $now = now();

        return LimitIncreaseRequest::query()
            ->with(['customer.bank', 'bank', 'merchant'])
            ->whereNotNull('bank_deadline_at')
            ->when($actor->portal() === Portal::Bank, fn (Builder $query) => $query->where('bank_id', $actor->organization_id))
            ->when($criteria->status !== null, fn (Builder $query) => $query->where('status', $criteria->status))
            ->when($criteria->open === true, fn (Builder $query) => $query->whereIn('status', LimitIncreaseStatus::openValues()))
            ->when($criteria->open === false, fn (Builder $query) => $query->whereNotIn('status', LimitIncreaseStatus::openValues()))
            ->when($term !== null, fn (Builder $query) => $query->matching((string) $term))
            ->orderByRaw("case when status in ('at_bank', 'awaiting_bank_manager') then 0 else 1 end")
            ->orderByRaw('case when closed_at is null then bank_deadline_at end')
            ->orderByDesc('closed_at')
            ->orderByDesc('id')
            ->paginate($criteria->perPage)
            ->through(fn (LimitIncreaseRequest $request): BankLimitIncreaseRow => BankLimitIncreaseRow::present($request, $now));
    }
}
