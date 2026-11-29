<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Bundle;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Resolves one bundle image from the private disk: anyone for an active bundle of an active store
 * (the customer offers), otherwise only staff who may view the bundle (BundlePolicy::viewImages).
 */
class ShowBundleImage
{
    use AsAction;

    public function handle(?User $viewer, Bundle $bundle, string $mediaUuid): Media
    {
        Gate::forUser($viewer)->authorize('viewImages', $bundle);

        return $bundle->media()->where('collection_name', Bundle::IMAGES)->where('uuid', $mediaUuid)->firstOrFail();
    }

    /**
     * `merchant.bundles.images.show`: streams the image to whoever may see it.
     */
    public function asController(ActionRequest $request, Bundle $bundle, string $media): BinaryFileResponse
    {
        $viewer = $request->user();
        $image = $this->handle($viewer instanceof User ? $viewer : null, $bundle, $media);

        return response()->file($image->getPath(), [
            'Content-Type' => $image->mime_type,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
