<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\StoreRatings;
use App\Models\Merchant;
use App\Models\OrderRating;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The ratings on a store page (GS6-06), newest first, public like the store page itself: stars,
 * comment and the customer's abbreviated name only («سالم و.»), with the store's average.
 */
class ListStoreRatings
{
    use AsAction;

    public function handle(Merchant $merchant, int $perPage = 20): StoreRatings
    {
        $page = $merchant->ratings()->with('customer')->latest('id')->paginate(min(max($perPage, 1), 50))
            ->through(fn (OrderRating $rating): array => [
                'public_id' => $rating->public_id,
                'stars' => $rating->stars,
                'comment' => $rating->comment,
                'customer' => $rating->customer->shopperDisplayName(),
                'rated_at' => $rating->created_at->toIso8601String(),
            ]);

        return new StoreRatings($merchant->averageRatingTenths(), $merchant->ratings_count, $page);
    }
}
