<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Models\ReplacementRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * One photo of a replacement request (the customer's or the inspection's) from the private disk, to the staff who may
 * see the request (MW-5.1 «أرفقت الزبونة صورتين»).
 */
class ShowReplacementPhoto
{
    use AsAction;

    public function handle(User $viewer, ReplacementRequest $request, string $mediaUuid): Media
    {
        Gate::forUser($viewer)->authorize('view', $request);

        return $request->media()
            ->whereIn('collection_name', [ReplacementRequest::CUSTOMER_PHOTOS, ReplacementRequest::INSPECTION_PHOTOS])
            ->where('uuid', $mediaUuid)->firstOrFail();
    }

    /**
     * `merchant.exchanges.photos.show`.
     */
    public function asController(ActionRequest $request, ReplacementRequest $replacement, string $media): BinaryFileResponse
    {
        $viewer = $request->user();
        abort_unless($viewer instanceof User, 403);
        $photo = $this->handle($viewer, $replacement, $media);

        return response()->file($photo->getPath(), [
            'Content-Type' => $photo->mime_type,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
