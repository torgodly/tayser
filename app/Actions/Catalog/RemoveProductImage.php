<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Http\Portals\PortalContext;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Deletes one of a product's images, found by its media uuid inside that product only.
 */
class RemoveProductImage
{
    use AsAction;

    public function handle(User $actor, Product $product, string $mediaUuid): void
    {
        Gate::forUser($actor)->authorize('update', $product);

        $product->media()->where('collection_name', Product::IMAGES)->where('uuid', $mediaUuid)->firstOrFail()->delete();

        $product->lastEditedBy()->associate($actor);
        $product->forceFill(['last_edited_at' => now()])->save();
    }

    public function asController(ActionRequest $request, Product $product, string $media): RedirectResponse
    {
        $this->handle(PortalContext::staff($request), $product, $media);

        return back();
    }
}
