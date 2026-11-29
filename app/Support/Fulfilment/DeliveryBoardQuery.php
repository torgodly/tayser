<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Fulfilment\DeliveryBoardTab as Tab;
use App\Enums\Orders\FulfilmentMethod;
use App\Models\CashCollection;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\AwaitingDriver;
use App\States\Fulfilment\DeliveryStatus\Returned;
use App\States\Orders\OrderStatus\DeliveryFailed;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\WithDriver;
use App\Support\Database\ContainsText;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which orders sit on which delivery board tab (MW-4.0). Only an order's newest attempt can be
 * waiting, assigned or returned (an earlier one is always rescheduled), so "has an attempt in
 * that state" is the newest attempt's state.
 */
final class DeliveryBoardQuery
{
    /**
     * The orders the viewer sees: their store (their branch when branch-bound), or the store for Tayser.
     *
     * @return Builder<Order>
     */
    public static function scoped(User $actor, Merchant $merchant): Builder
    {
        $query = Order::query()->whereBelongsTo($merchant);

        return $actor->branch_id === null ? $query : $query->where('branch_id', $actor->branch_id);
    }

    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public static function onTab(Builder $query, ?Tab $tab): Builder
    {
        if ($tab !== null) {
            return $query->where(fn (Builder $scoped) => self::apply($scoped, $tab));
        }

        return $query->where(function (Builder $any): void {
            foreach (Tab::cases() as $each) {
                $any->orWhere(fn (Builder $scoped) => self::apply($scoped, $each));
            }
        });
    }

    /**
     * @param  Builder<Order>  $query
     */
    public static function search(Builder $query, string $term): void
    {
        $query->where(function (Builder $match) use ($term): void {
            ContainsText::where($match, 'reference', $term);
            $match->orWhereHas('customer', fn (Builder $customer) => ContainsText::where($customer, 'name', $term))
                ->orWhereHas('deliveries.driver', fn (Builder $driver) => ContainsText::where($driver, 'name', $term));
        });
    }

    /**
     * Needs latestDelivery and cashCollection loaded.
     */
    public static function tabOf(Order $order): ?Tab
    {
        $attempt = $order->latestDelivery;

        return match (true) {
            $order->cashCollection?->status === CashCollectionStatus::AwaitingCash && $order->cashCollection->driver_id !== null => Tab::AwaitingCash,
            $order->status instanceof WithDriver => Tab::WithDriver,
            $order->status instanceof DeliveryFailed => Tab::Failed,
            ! $order->status instanceof Ready => null,
            $order->fulfilment === FulfilmentMethod::Pickup || $attempt?->status instanceof Returned => Tab::InBranch,
            $attempt?->status instanceof Assigned => Tab::Assigned,
            default => Tab::AwaitingDriver,
        };
    }

    /**
     * @param  Builder<Order>  $query
     */
    private static function apply(Builder $query, Tab $tab): void
    {
        $ready = Ready::$name;

        match ($tab) {
            Tab::InBranch => $query->where('status', $ready)->where(fn (Builder $branch) => $branch
                ->where('fulfilment', FulfilmentMethod::Pickup)
                ->orWhereHas('deliveries', fn (Builder $attempt) => $attempt->where('status', Returned::$name))),
            Tab::AwaitingDriver => $query->where('status', $ready)->where('fulfilment', FulfilmentMethod::Delivery)
                ->where(fn (Builder $waiting) => $waiting->whereDoesntHave('deliveries')
                    ->orWhereHas('deliveries', fn (Builder $attempt) => $attempt->where('status', AwaitingDriver::$name))),
            Tab::Assigned => $query->where('status', $ready)->whereHas('deliveries', fn (Builder $attempt) => $attempt->where('status', Assigned::$name)),
            Tab::WithDriver => $query->where('status', WithDriver::$name),
            Tab::Failed => $query->where('status', DeliveryFailed::$name),
            Tab::AwaitingCash => $query->whereHas('cashCollection', fn (Builder $cash) => self::cashWithDriver($cash)),
        };
    }

    /**
     * @param  Builder<CashCollection>  $query
     */
    private static function cashWithDriver(Builder $query): void
    {
        $query->whereNotNull('driver_id')->where('status', CashCollectionStatus::AwaitingCash);
    }
}
