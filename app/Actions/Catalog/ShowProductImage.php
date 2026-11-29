<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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

    /**
     * `merchant.products.images.show`: streams the image from the private disk to whoever may see it.
     */
    public function asController(ActionRequest $request, Product $product, string $media): BinaryFileResponse
    {
        $viewer = $request->user();
        $image = $this->handle($viewer instanceof User ? $viewer : null, $product, $media);

        return response()->file($image->getPath(), [
            'Content-Type' => $image->mime_type,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
