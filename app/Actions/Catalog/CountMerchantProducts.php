<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\ProductFilter;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The MW-2.0 KPI strip: how many products each tab holds (all, drafts, published, archived,
 * cash only, running low), counted with the same filters as ListMerchantProducts.
 */
class CountMerchantProducts
{
    use AsAction;

    /**
     * @return array<string, int>
     */
    public function handle(User $actor, Merchant $merchant): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Product::class, $merchant]);

        $counts = [];

        foreach (ProductFilter::TABS as $tab) {
            $counts[$tab] = $merchant->products()->inCatalogTab($tab, $actor->branch_id)->count();
        }

        return $counts;
    }
}
