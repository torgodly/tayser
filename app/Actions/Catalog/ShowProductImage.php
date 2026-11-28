<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Resolves one product image for download from the private disk: anyone for a product
 * customers can see, otherwise only staff who may view the product (ProductPolicy::viewImages).
 * The future file route streams the returned media.
 */
class ShowProductImage
{
    use AsAction;

    public function handle(?User $viewer, Product $product, string $mediaUuid): Media
    {
        Gate::forUser($viewer)->authorize('viewImages', $product);

        return $product->media()->where('collection_name', Product::IMAGES)->where('uuid', $mediaUuid)->firstOrFail();
    }
}
