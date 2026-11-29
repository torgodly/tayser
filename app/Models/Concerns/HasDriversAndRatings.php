<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Driver;
use App\Models\OrderRating;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A store's fulfilment records (Fulfilment domain): its driver registry and the customers'
 * ratings, with the running aggregate kept on the store row (`ratings_count`,
 * `ratings_stars_total`) for the store page (GS6-06).
 */
trait HasDriversAndRatings
{
    /**
     * @return HasMany<Driver, $this>
     */
    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    /**
     * @return HasMany<OrderRating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(OrderRating::class);
    }

    /**
     * The average stars in tenths (43 = 4.3), so no float is stored or compared; null before
     * the first rating.
     */
    public function averageRatingTenths(): ?int
    {
        $count = (int) $this->getAttribute('ratings_count');

        return $count === 0 ? null : intdiv((int) $this->getAttribute('ratings_stars_total') * 10 + intdiv($count, 2), $count);
    }
}
