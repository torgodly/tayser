<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\ProductFilter;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The MW-2.0 KPI strip: how many products each tab holds (all, drafts, published, archived,
 * cash only, running low), counted with the same filters as ListMerchantProducts, plus the
 * drafts that have an image and can go out with the bulk «نشر» (`publishable_drafts`).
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

        $counts['publishable_drafts'] = $merchant->products()->inCatalogTab(ProductFilter::DRAFTS)
            ->whereHas('media', fn (Builder $media) => $media->where('collection_name', Product::IMAGES))->count();

        return $counts;
    }
}
