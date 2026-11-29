<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderRating;
use App\States\Orders\OrderStatus\Completed;
use App\States\Orders\OrderStatus\Delivered;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step: rates a delivered order once (GS6-06), 1–5 stars and an optional comment of up
 * to 500 characters. The rating shows on the store page, and the store's count and star total
 * move in the same transaction (an atomic increment, so concurrent ratings never lose one).
 */
class RateOrder
{
    use AsAction;

    public function handle(Customer $customer, Order $order, int $stars, ?string $comment = null): OrderRating
    {
        if ($order->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        $comment = $comment === null || trim($comment) === '' ? null : trim($comment);
        $this->validate($order, $stars, $comment);

        try {
            return DB::transaction(function () use ($customer, $order, $stars, $comment): OrderRating {
                $rating = new OrderRating(['stars' => $stars, 'comment' => $comment]);
                $rating->forceFill(['order_id' => $order->id, 'merchant_id' => $order->merchant_id, 'customer_id' => $customer->id])->save();
                Merchant::query()->whereKey($order->merchant_id)->incrementEach(['ratings_count' => 1, 'ratings_stars_total' => $stars]);

                return $rating;
            });
        } catch (UniqueConstraintViolationException) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::AlreadyRated);
        }
    }

    private function validate(Order $order, int $stars, ?string $comment): void
    {
        if (! $order->status instanceof Delivered && ! $order->status instanceof Completed) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::NotDelivered);
        }

        if ($stars < 1 || $stars > 5) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::StarsInvalid);
        }

        if ($comment !== null && mb_strlen($comment) > OrderRating::COMMENT_MAX) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::CommentTooLong);
        }

        if (OrderRating::query()->whereBelongsTo($order)->exists()) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::AlreadyRated);
        }
    }
}
