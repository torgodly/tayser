<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Enums\Orders\OrderRefusalReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Order;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use Illuminate\Database\Eloquent\Builder;

/**
 * The merchant's response window (GS5-05, ADR 0006 Orders §10): an order waiting for its first
 * answer (new, or held from new) is overdue once `respond_by` is reached, unless the deadline is
 * paused (bank unreachable). The auto-rejection job selects with `overdue()` and every merchant
 * decision refuses with `ensureOpen()`, so both judge the same instant the same way.
 */
final class ResponseDeadline
{
    public static function awaitsResponse(Order $order): bool
    {
        return $order->status instanceof NewOrder || ($order->status instanceof OnHold && $order->held_from === NewOrder::$name);
    }

    public static function passed(Order $order): bool
    {
        return self::awaitsResponse($order) && $order->deadline_paused_at === null && ! $order->respond_by->isFuture();
    }

    /**
     * Refuses a decision on an order whose response window is over; the auto-rejection closes it.
     */
    public static function ensureOpen(Order $order): void
    {
        if (self::passed($order)) {
            throw new OrderRefusal(OrderRefusalReason::DeadlinePassed);
        }
    }

    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public static function overdue(Builder $query): Builder
    {
        return $query->where('respond_by', '<=', now())->where(fn (Builder $waiting) => $waiting
            ->whereState('status', NewOrder::class)
            ->orWhere(fn (Builder $held) => $held->whereState('status', OnHold::class)
                ->where('held_from', NewOrder::$name)->whereNull('deadline_paused_at')));
    }
}
