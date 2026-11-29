<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Http\Portals\PortalContext;
use App\Models\Bundle;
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
 * Adds an image to a bundle (MW-2.4), as for products: JPEG, PNG or WebP up to 5 MB, stored on the
 * private disk under a random name and served through ShowBundleImage.
 */
class AddBundleImage
{
    use AsAction;

    public function handle(User $actor, Bundle $bundle, UploadedFile $image): Media
    {
        Gate::forUser($actor)->authorize('update', $bundle);
        Validator::make(['image' => $image], CatalogRules::image())->validate();

        $media = $bundle->addMedia($image)
            ->usingFileName(str()->ulid()->toBase32().'.'.$image->guessExtension())
            ->toMediaCollection(Bundle::IMAGES);

        $bundle->lastEditedBy()->associate($actor)->save();

        return $media;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['image' => ['required', 'file']];
    }

    public function asController(ActionRequest $request, Bundle $bundle): RedirectResponse
    {
        $image = $request->file('image');

        if ($image instanceof UploadedFile) {
            $this->handle(PortalContext::staff($request), $bundle, $image);
        }

        return back();
    }
}
