<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\BannerStatus;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Banner;
use App\Models\User;
use App\Support\Catalog\BannerLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Publishes a banner (A-6.1 «نشر البانر»): single confirmation by the content team. It needs an
 * image and a schedule that has not ended; it shows from `starts_at` until `ends_at`.
 */
class PublishBanner
{
    use AsAction;

    public function handle(User $actor, Banner $banner): Banner
    {
        Gate::forUser($actor)->authorize('update', $banner);

        return DB::transaction(function () use ($actor, $banner): Banner {
            $banner = Banner::query()->lockForUpdate()->findOrFail($banner->id);

            if ($banner->status === BannerStatus::Published || $banner->hasExpired(now()) || ! $banner->hasMedia(Banner::IMAGE)) {
                throw new CatalogRefusal(CatalogRefusalReason::BannerNotPublishable);
            }

            BannerLifecycle::transition($banner, BannerStatus::Published, $actor);

            return $banner;
        });
    }
}
