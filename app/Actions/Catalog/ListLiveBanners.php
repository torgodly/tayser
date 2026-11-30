<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\BannerPlacement;
use App\Models\Banner;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The banners a customer sees now in one placement (C-3.1), ordered by position: published,
 * inside their schedule and meant for the customer's city (or every city).
 */
class ListLiveBanners
{
    use AsAction;

    /**
     * @return Collection<int, array{public_id: string, title: string, position: int, image: string|null, target: array{type: string, public_id: string}}>
     */
    public function handle(BannerPlacement $placement = BannerPlacement::Home, ?string $city = null): Collection
    {
        return Banner::query()
            ->liveAt(now())
            ->where('placement', $placement)
            ->with(['target', 'media'])
            ->orderBy('position')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Banner $banner): bool => $banner->showsInCity($city))
            ->map(fn (Banner $banner): array => [
                'public_id' => $banner->public_id,
                'title' => $banner->title,
                'position' => $banner->position,
                'image' => $banner->getFirstMedia(Banner::IMAGE)?->uuid,
                'target' => ['type' => $banner->target_type, 'public_id' => $banner->target->public_id],
            ])
            ->values();
    }
}
