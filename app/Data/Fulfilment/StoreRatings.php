<?php

declare(strict_types=1);

namespace App\Data\Fulfilment;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The ratings section of a store page (GS6-06): the average in tenths of a star (43 = 4.3, null
 * before the first rating), the count, and a page of ratings (stars, comment, abbreviated
 * customer name, date).
 */
final readonly class StoreRatings
{
    /**
     * @param  LengthAwarePaginator<int, array{public_id: string, stars: int, comment: string|null, customer: string, rated_at: string}>  $ratings
     */
    public function __construct(
        public ?int $averageTenths,
        public int $count,
        public LengthAwarePaginator $ratings,
    ) {}
}
