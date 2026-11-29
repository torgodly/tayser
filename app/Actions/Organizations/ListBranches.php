<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Models\Branch;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A store's branches with their hours and acceptance mode (MW-11.1); branch staff see only their own
 * branch. A store has few branches, so the list is not paginated.
 */
class ListBranches
{
    use AsAction;

    /**
     * @return Collection<int, Branch>
     */
    public function handle(User $actor, Merchant $merchant): Collection
    {
        Gate::forUser($actor)->authorize('viewAny', [Branch::class, $merchant]);

        return $merchant->branches()
            ->when($actor->branch_id !== null, fn (Builder $query) => $query->whereKey($actor->branch_id))
            ->withCount('users')
            ->orderBy('name')
            ->get();
    }
}
