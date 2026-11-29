<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\ProductFilter;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's product table (MW-2.0) for one KPI tab and search, with categories, variants,
 * their stock (only the actor's branch for branch-bound staff, or the branch the owner picked)
 * and images in a fixed number of queries. "All" leaves archived products out; they have their own tab.
 */
class ListMerchantProducts
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function handle(User $actor, Merchant $merchant, ProductFilter $filter = new ProductFilter): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', [Product::class, $merchant]);

        $branchId = $actor->branch_id ?? $filter->branch?->id;

        return $merchant->products()
            ->inCatalogTab($filter->tab, $branchId)
            ->matching($filter->search)
            ->when($filter->category !== null, fn ($scoped) => $scoped->whereBelongsTo($filter->category))
            ->with([
                'category',
                'lastEditedBy',
                'media',
                'variants.stocks' => fn ($stocks) => $stocks->when($branchId !== null, fn ($scoped) => $scoped->where('branch_id', $branchId)),
            ])
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate(min(max($filter->perPage, 1), 100));
    }
}
