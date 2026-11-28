<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Catalog\BannerPlacement;
use App\Enums\Catalog\BannerStatus;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonInterface;
use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A Tayser banner (A-6.1, BN-nnnn): a title, a 1200×400 image, a target (category, merchant or
 * product), a placement, a schedule and an optional city audience. It is live while published
 * and inside its schedule; "expired" is derived from `ends_at`.
 *
 * @property int $id
 * @property string $public_id
 * @property string $title
 * @property string $target_type
 * @property int $target_id
 * @property BannerPlacement $placement
 * @property int $position
 * @property list<string>|null $cities
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property BannerStatus $status
 * @property int $created_by_id
 * @property int $last_edited_by_id
 * @property Carbon|null $published_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Category|Merchant|Product $target
 */
#[Fillable(['title', 'placement', 'position', 'cities', 'starts_at', 'ends_at', 'status', 'published_at'])]
#[RouteKey('public_id')]
class Banner extends Model implements HasMedia
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory, HasPublicId, InteractsWithMedia;

    public const string IMAGE = 'image';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'placement' => 'home',
        'position' => 1,
        'cities' => null,
        'status' => 'draft',
        'published_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'placement' => BannerPlacement::class,
            'position' => 'integer',
            'cities' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => BannerStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::IMAGE)->useDisk('local')->singleFile()->acceptsMimeTypes(Product::IMAGE_MIME_TYPES);
    }

    /**
     * @return MorphTo<Category|Merchant|Product, $this>
     */
    public function target(): MorphTo
    {
        /** @var MorphTo<Category|Merchant|Product, $this> */
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lastEditedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by_id');
    }

    /**
     * Published banners inside their schedule at `$now`.
     *
     * @param  Builder<self>  $query
     */
    public function scopeLiveAt(Builder $query, CarbonInterface $now): void
    {
        $query->where('status', BannerStatus::Published)->where('starts_at', '<=', $now)->where('ends_at', '>', $now);
    }

    public function reference(): string
    {
        return sprintf('BN-%04d', $this->id);
    }

    public function hasExpired(CarbonInterface $now): bool
    {
        return $this->ends_at->lessThanOrEqualTo($now);
    }

    public function showsInCity(?string $city): bool
    {
        return $this->cities === null || ($city !== null && in_array($city, $this->cities, true));
    }
}
