<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Data\Activation\ActivationListCriteria;
use App\Enums\Identity\Portal;
use App\Models\ActivationRequest;
use App\Models\User;
use App\Support\Database\ContainsText;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The activation requests a bank officer works through, closest deadline first with the match
 * result (B2-01); Tayser sees every bank's requests to monitor response times. Eager-loaded for a
 * fixed number of queries per page.
 */
class ListActivationRequests
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, ActivationRequest>
     */
    public function handle(User $actor, ActivationListCriteria $criteria = new ActivationListCriteria): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', ActivationRequest::class);

        return ActivationRequest::query()
            ->with(['customer', 'bank', 'assignedTo'])
            ->when($actor->portal() === Portal::Bank, fn (Builder $query) => $query->whereBelongsTo($actor->organization, 'bank'))
            ->when($criteria->status !== null, fn (Builder $query) => $query->where('status', $criteria->status))
            ->when($criteria->outcome !== null, fn (Builder $query) => $query->where('match_outcome', $criteria->outcome))
            ->when($criteria->onlyMine, fn (Builder $query) => $query->whereBelongsTo($actor, 'assignedTo'))
            ->when($criteria->search !== null && trim($criteria->search) !== '', fn (Builder $query) => $this->search($query, trim((string) $criteria->search)))
            ->orderBy('due_at')
            ->orderBy('id')
            ->paginate($criteria->perPage);
    }

    /**
     * @param  Builder<ActivationRequest>  $query
     */
    private function search(Builder $query, string $term): void
    {
        $query->where(fn (Builder $match) => $match
            ->where('reference', strtoupper($term))
            ->orWhereHas('customer', fn (Builder $customer) => ContainsText::where($customer, 'name', $term)));
    }
}
