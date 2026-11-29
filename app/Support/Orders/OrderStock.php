<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Actions\Catalog\CommitStock;
use App\Actions\Catalog\ReleaseStock;
use App\Actions\Catalog\ReserveStockItems;
use App\Data\Catalog\StockReservationLine;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\OrderItem;
use Closure;

/**
 * Order lines' stock through the Catalog's reserve (all lines at once, ReserveStockItems), release
 * and commit by reference
 * (`order_item:{public_id}@{branch id}`). Rows are always touched in ascending branch-stock id,
 * across every order of a checkout, as the last step of the Orders lock order (checkout or sale
 * session, the customer, the order rows, then stock rows by id), so two orders sharing products
 * never deadlock.
 */
final class OrderStock
{
    /**
     * @param  iterable<OrderItem>  $items  lines with their order loaded, each at its order's branch
     */
    public static function reserve(iterable $items): void
    {
        $items = (new OrderItem)->newCollection(collect($items)->values()->all());
        $items->loadMissing(['variant', 'order.branch']);

        ReserveStockItems::run(array_values(array_map(fn (OrderItem $item): StockReservationLine => new StockReservationLine(
            $item->variant, $item->order->branch, $item->quantity, $item->stockReference($item->order->branch_id),
        ), $items->all())));
    }

    /**
     * Locks the lines' stock rows at every given branch in one pass, in ascending id, before a
     * move touches several branches (a transfer releases at one and reserves at another).
     *
     * @param  iterable<OrderItem>  $items
     * @param  list<Branch>  $branches
     */
    public static function lockAcross(iterable $items, array $branches): void
    {
        BranchStock::query()
            ->whereIn('product_variant_id', collect($items)->pluck('product_variant_id'))
            ->whereIn('branch_id', array_map(fn (Branch $branch): int => $branch->id, $branches))
            ->orderBy('id')->lockForUpdate()->pluck('id');
    }

    /**
     * @param  iterable<OrderItem>  $items
     */
    public static function release(iterable $items): void
    {
        self::each($items, fn (OrderItem $item, Branch $branch) => ReleaseStock::run($item->variant, $branch, $item->quantity, $item->stockReference($branch->id)));
    }

    /**
     * @param  iterable<OrderItem>  $items
     */
    public static function commit(iterable $items): void
    {
        self::each($items, fn (OrderItem $item, Branch $branch) => CommitStock::run($item->variant, $branch, $item->quantity, $item->stockReference($branch->id)));
    }

    /**
     * Whether every line can still be handed over from its branch: its stock row is on sale.
     *
     * @param  iterable<OrderItem>  $items
     */
    public static function allAvailable(iterable $items, Branch $branch): bool
    {
        $items = collect($items);
        $available = BranchStock::query()->whereBelongsTo($branch)->where('is_available', true)
            ->whereIn('product_variant_id', $items->pluck('product_variant_id'))->pluck('product_variant_id');

        return $items->every(fn (OrderItem $item): bool => $available->contains($item->product_variant_id));
    }

    /**
     * @param  iterable<OrderItem>  $items
     * @param  Closure(OrderItem, Branch): mixed  $move
     */
    private static function each(iterable $items, Closure $move): void
    {
        $items = (new OrderItem)->newCollection(collect($items)->values()->all());
        $items->loadMissing(['variant', 'order.branch']);
        $stockIds = BranchStock::query()
            ->whereIn('product_variant_id', $items->pluck('product_variant_id'))
            ->whereIn('branch_id', $items->map(fn (OrderItem $item): int => $item->order->branch_id))
            ->get(['id', 'product_variant_id', 'branch_id'])
            ->mapWithKeys(fn (BranchStock $stock): array => ["{$stock->product_variant_id}:{$stock->branch_id}" => $stock->id]);

        $items->sortBy(fn (OrderItem $item): int => (int) ($stockIds["{$item->product_variant_id}:{$item->order->branch_id}"] ?? PHP_INT_MAX))
            ->each(fn (OrderItem $item) => $move($item, $item->order->branch));
    }
}
