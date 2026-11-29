<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Http\Portals\PortalContext;
use App\Models\Bundle;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Deletes one of a bundle's images, found by its media uuid inside that bundle only.
 */
class RemoveBundleImage
{
    use AsAction;

    public function handle(User $actor, Bundle $bundle, string $mediaUuid): void
    {
        Gate::forUser($actor)->authorize('update', $bundle);

        $bundle->media()->where('collection_name', Bundle::IMAGES)->where('uuid', $mediaUuid)->firstOrFail()->delete();
        $bundle->lastEditedBy()->associate($actor)->save();
    }

    public function asController(ActionRequest $request, Bundle $bundle, string $media): RedirectResponse
    {
        $this->handle(PortalContext::staff($request), $bundle, $media);

        return back();
    }
}
