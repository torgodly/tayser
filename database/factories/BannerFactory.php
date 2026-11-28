<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Catalog\BannerPlacement;
use App\Enums\Catalog\BannerStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\UploadedFile;

/**
 * Banners default to a draft targeting a new category, scheduled from today for 30 days.
 *
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $author = User::factory();

        return [
            'title' => 'دفّي بيتك بالتقسيط',
            'target_type' => 'category',
            'target_id' => Category::factory(),
            'placement' => BannerPlacement::Home,
            'position' => 1,
            'cities' => null,
            'starts_at' => now()->startOfDay(),
            'ends_at' => now()->startOfDay()->addDays(30),
            'status' => BannerStatus::Draft,
            'created_by_id' => $author,
            'last_edited_by_id' => fn (array $attributes) => $attributes['created_by_id'],
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => BannerStatus::Published, 'published_at' => now()]);
    }

    public function withImage(): static
    {
        return $this->afterCreating(fn (Banner $banner) => $banner
            ->addMedia(UploadedFile::fake()->image('banner.jpg', 1200, 400))
            ->toMediaCollection(Banner::IMAGE));
    }
}
