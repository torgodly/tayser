<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Data\Replacements\ReplacementListFilter;
use App\Models\Merchant;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\Support\Replacements\ReplacementQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's replacement requests (MW-5.0), filtered by tab, branch, period, pickup or delivery and a search by
 * request or order reference or customer name; the requests waiting for an answer first, by deadline. Branch-bound
 * staff see only their branch.
 */
class ListMerchantReplacements
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, ReplacementRequest>
     */
    public function handle(User $actor, Merchant $merchant, ReplacementListFilter $filter = new ReplacementListFilter): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', [ReplacementRequest::class, $merchant]);

        return ReplacementQuery::filtered(ReplacementRequest::query()->visibleTo($actor), $filter)
            ->with(['customer', 'branch', 'order', 'item', 'variant.product.media'])
            ->paginate(min(max($filter->perPage, 1), 100));
    }
}
