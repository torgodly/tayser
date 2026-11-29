<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Models\Bundle;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\DeliveryFailed;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\States\Orders\OrderStatus\OrderStatus;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Preparing;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\WithDriver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * «الطلبات القائمة» as the catalogue counts them (MW-2.1 price change and archive, MW-2.4 stop
 * bundle, variant removal): orders whose price is fixed and that are still in progress, holding a
 * product directly or inside a bundle line.
 */
final class OpenOrders
{
    /** @var list<class-string<OrderStatus>> */
    public const array STATES = [
        NewOrder::class, OnHold::class, PartiallyRejected::class, Accepted::class, Preparing::class, Ready::class,
        WithDriver::class, DeliveryFailed::class,
    ];

    public static function ofProduct(Product $product): int
    {
        return Order::query()->whereBelongsTo($product->merchant)->whereState('status', self::STATES)
            ->whereHas('items', fn (Builder $items) => $items->where(fn (Builder $line) => $line
                ->whereHas('variant', fn (Builder $variant) => $variant->whereBelongsTo($product))
                ->orWhereHas('components.variant', fn (Builder $variant) => $variant->whereBelongsTo($product))))
            ->count();
    }

    /**
     * Loads `open_orders_count` on each bundle in one query: its lines on open orders.
     *
     * @param  EloquentCollection<int, Bundle>  $bundles
     * @return EloquentCollection<int, Bundle>
     */
    public static function countOnBundles(EloquentCollection $bundles): EloquentCollection
    {
        return $bundles->loadCount(['orderItems as open_orders_count' => fn ($items) => $items
            ->whereHas('order', fn (Builder $order) => $order->whereState('status', self::STATES))]);
    }

    public static function holdVariant(ProductVariant $variant): bool
    {
        return OrderItem::query()
            ->whereHas('order', fn (Builder $order) => $order->whereState('status', self::STATES))
            ->where(fn (Builder $line) => $line->whereBelongsTo($variant, 'variant')
                ->orWhereHas('components', fn (Builder $component) => $component->whereBelongsTo($variant, 'variant')))
            ->exists();
    }
}
