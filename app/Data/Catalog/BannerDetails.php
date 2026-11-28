<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Enums\Catalog\BannerPlacement;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use Carbon\CarbonInterface;

/**
 * A banner as the content team drafts it (A-6.1): title, target, placement and position, the
 * schedule and the cities it shows in (null: every city).
 */
final readonly class BannerDetails
{
    /**
     * @param  list<string>|null  $cities
     */
    public function __construct(
        public string $title,
        public Category|Merchant|Product $target,
        public CarbonInterface $startsAt,
        public CarbonInterface $endsAt,
        public BannerPlacement $placement = BannerPlacement::Home,
        public int $position = 1,
        public ?array $cities = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'title' => trim($this->title),
            'placement' => $this->placement,
            'position' => $this->position,
            'cities' => $this->cities === null || $this->cities === [] ? null : array_values(array_unique($this->cities)),
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
        ];
    }
}
