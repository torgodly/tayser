<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\ProductFilter;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's product table (MW-2.0) for one KPI tab and search, with categories, variants,
 * their stock (only the actor's branch for branch-bound staff, or the branch the owner picked)
 * and images in a fixed number of queries. "All" leaves archived products out; they have their own tab.
 * Sorted by the latest edits, or by the price the row shows («سعرك»: installment, or cash in a
 * cash-only category).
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
                'variants.stocks' => fn ($stocks) => $stocks->with('branch')->when($branchId !== null, fn ($scoped) => $scoped->where('branch_id', $branchId)),
            ])
            ->when(
                in_array($filter->sort, ProductFilter::SORTS, true),
                fn (Builder $sorted) => $sorted->orderBy($this->shownPrice(), $filter->sort === 'price' ? 'asc' : 'desc'),
                fn (Builder $latest) => $latest->latest('updated_at'),
            )
            ->orderByDesc('id')
            ->paginate(min(max($filter->perPage, 1), 100));
    }

    /**
     * The price the row shows, per its category: installment, or cash in a cash-only category.
     *
     * @return Builder<Category>
     */
    private function shownPrice(): Builder
    {
        return Category::query()
            ->selectRaw('CASE WHEN categories.installments_allowed THEN products.merchant_installment_amount ELSE products.merchant_cash_amount END')
            ->whereColumn('categories.id', 'products.category_id');
    }
}
