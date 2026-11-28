<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Banner;
use App\Models\User;
use App\Support\Catalog\CatalogRules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Sets a banner's image (A-6.1: 1200 × 400), replacing the previous one. JPEG, PNG or WebP of at
 * most 5 MB, at least 1200 × 400 pixels, kept on the private disk.
 */
class AttachBannerImage
{
    use AsAction;

    public function handle(User $actor, Banner $banner, UploadedFile $image): Media
    {
        Gate::forUser($actor)->authorize('update', $banner);

        $rules = CatalogRules::image();
        $rules['image'][] = 'dimensions:min_width=1200,min_height=400';
        Validator::make(['image' => $image], $rules)->validate();

        return $banner->addMedia($image)
            ->usingFileName(str()->ulid()->toBase32().'.'.$image->guessExtension())
            ->toMediaCollection(Banner::IMAGE);
    }
}
