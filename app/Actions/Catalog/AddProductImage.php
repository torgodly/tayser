<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Http\Portals\PortalContext;
use App\Models\Product;
use App\Models\User;
use App\Support\Catalog\CatalogRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Adds an image to a product (MW-2.2: at least one, white background preferred). Only JPEG,
 * PNG and WebP up to 5 MB; files live on the private disk and are served through
 * ShowProductImage.
 */
class AddProductImage
{
    use AsAction;

    public function handle(User $actor, Product $product, UploadedFile $image): Media
    {
        Gate::forUser($actor)->authorize('update', $product);
        Validator::make(['image' => $image], CatalogRules::image())->validate();

        $media = $product->addMedia($image)
            ->usingFileName(str()->ulid()->toBase32().'.'.$image->guessExtension())
            ->toMediaCollection(Product::IMAGES);

        $product->lastEditedBy()->associate($actor);
        $product->forceFill(['last_edited_at' => now()])->save();

        return $media;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['image' => ['required', 'file']];
    }

    public function asController(ActionRequest $request, Product $product): RedirectResponse
    {
        $image = $request->file('image');

        if ($image instanceof UploadedFile) {
            $this->handle(PortalContext::staff($request), $product, $image);
        }

        return back();
    }
}
