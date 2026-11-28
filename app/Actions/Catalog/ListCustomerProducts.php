<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\CustomerProductView;
use App\Models\Category;
use App\Models\Product;
use App\Settings\PlatformSettings;
use Illuminate\Pagination\LengthAwarePaginator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The products a customer can browse (C-3.2), newest first, optionally in one category or
 * matching a search: published, not hidden by Tayser, from active stores, in sellable
 * categories. Each item is a CustomerProductView, so no merchant price or rate leaves.
 */
class ListCustomerProducts
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    /**
     * @return LengthAwarePaginator<int, CustomerProductView>
     */
    public function handle(?Category $category = null, ?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        $mode = $this->settings->cash_purchase_mode;

        $page = Product::query()
            ->visibleToCustomers($mode)
            ->when($category !== null, fn ($query) => $query->whereBelongsTo($category))
            ->matching($search)
            ->with(['merchant', 'category', 'variants.stocks', 'media'])
            ->latest('published_at')
            ->orderByDesc('id')
            ->paginate(min(max($perPage, 1), 50));

        /** @var LengthAwarePaginator<int, CustomerProductView> */
        return $page->through(fn (Product $product): CustomerProductView => CustomerProductView::of($product, $mode));
    }
}
