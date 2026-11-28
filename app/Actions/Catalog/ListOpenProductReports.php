<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\ProductReport;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser's report queue (A-6.0 «بلاغات منتجات»): open reports, newest first, each with its
 * product, the product's store and how many open reports that product has.
 */
class ListOpenProductReports
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, ProductReport>
     */
    public function handle(User $actor, int $perPage = 25): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', ProductReport::class);

        return ProductReport::query()
            ->open()
            ->with(['product' => fn ($product) => $product->with(['merchant', 'category'])->withCount([
                'reports as open_reports_count' => fn ($reports) => $reports->open(),
            ])])
            ->latest()
            ->orderByDesc('id')
            ->paginate(min(max($perPage, 1), 100));
    }
}
