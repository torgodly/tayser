<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\ApplicationQueueCriteria;
use App\Models\MerchantApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser's application queue (A-3.0 «طلبات انضمام», A-3.1): applications waiting for operations or
 * for the applicant, closest answer deadline first, so the SLA badge («يتبقى يوم») can be shown.
 * Eager-loaded for a fixed number of queries per page.
 */
class ListMerchantApplications
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, MerchantApplication>
     */
    public function handle(User $actor, ApplicationQueueCriteria $criteria = new ApplicationQueueCriteria): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', MerchantApplication::class);
        $term = trim((string) $criteria->search);

        return MerchantApplication::query()
            ->with(['transferBank', 'reviewedBy', 'media'])
            ->whereIn('status', $criteria->statuses())
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->where('cr_number', strtoupper($term))
                ->orWhere('business->trade_name', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->orderByRaw('review_due_at is null')
            ->orderBy('review_due_at')
            ->orderBy('id')
            ->paginate($criteria->perPage);
    }
}
