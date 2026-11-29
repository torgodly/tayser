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
use App\Models\ProductVariant;
use Closure;
use Illuminate\Database\Eloquent\Collection;

/**
 * Order lines' stock through the Catalog's reserve (all lines at once, ReserveStockItems), release
 * and commit by reference (`order_item:{public_id}@{branch id}`). A bundle line moves one piece of
 * each of its items per bundle under the line's reference (each item is its own stock row). Rows
 * are always touched in ascending branch-stock id, across every order of a checkout, as the last
 * step of the Orders lock order (checkout or sale session, the customer, the order rows, then stock
 * rows by id), so two orders sharing products never deadlock.
 */
final class OrderStock
{
    /**
     * @param  iterable<OrderItem>  $items  lines with their order loaded, each at its order's branch
     */
    public static function reserve(iterable $items): void
    {
        $lines = [];

        foreach (self::loaded($items) as $item) {
            foreach ($item->stockUnits() as $unit) {
                $lines[] = new StockReservationLine($unit['variant'], $item->order->branch, $unit['quantity'], $item->stockReference($item->order->branch_id));
            }
        }

        ReserveStockItems::run($lines);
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
            ->whereIn('product_variant_id', self::variantIds(self::loaded($items)))
            ->whereIn('branch_id', array_map(fn (Branch $branch): int => $branch->id, $branches))
            ->orderBy('id')->lockForUpdate()->pluck('id');
    }

    /**
     * @param  iterable<OrderItem>  $items
     */
    public static function release(iterable $items): void
    {
        self::each($items, fn (OrderItem $item, ProductVariant $variant, int $quantity, Branch $branch) => ReleaseStock::run($variant, $branch, $quantity, $item->stockReference($branch->id)));
    }

    /**
     * @param  iterable<OrderItem>  $items
     */
    public static function commit(iterable $items): void
    {
        self::each($items, fn (OrderItem $item, ProductVariant $variant, int $quantity, Branch $branch) => CommitStock::run($variant, $branch, $quantity, $item->stockReference($branch->id)));
    }

    /**
     * Whether every line can still be handed over from its branch: each of its stock rows is on sale.
     *
     * @param  iterable<OrderItem>  $items
     */
    public static function allAvailable(iterable $items, Branch $branch): bool
    {
        $needed = self::variantIds(self::loaded($items));
        $available = BranchStock::query()->whereBelongsTo($branch)->where('is_available', true)
            ->whereIn('product_variant_id', $needed)->pluck('product_variant_id');

        return array_diff($needed, $available->all()) === [];
    }

    /**
     * @param  iterable<OrderItem>  $items
     * @return Collection<int, OrderItem>
     */
    private static function loaded(iterable $items): Collection
    {
        $items = (new OrderItem)->newCollection(collect($items)->values()->all());

        return $items->loadMissing(['variant', 'components.variant', 'order.branch']);
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     * @return list<int>
     */
    private static function variantIds(Collection $items): array
    {
        return array_values(array_unique($items->flatMap(fn (OrderItem $item): array => array_map(fn (array $unit): int => $unit['variant']->id, $item->stockUnits()))->all()));
    }

    /**
     * Runs `$move` for every stock unit of the lines, in ascending branch-stock id.
     *
     * @param  iterable<OrderItem>  $items
     * @param  Closure(OrderItem, ProductVariant, int, Branch): mixed  $move
     */
    private static function each(iterable $items, Closure $move): void
    {
        $items = self::loaded($items);
        $stockIds = BranchStock::query()
            ->whereIn('product_variant_id', self::variantIds($items))
            ->whereIn('branch_id', $items->map(fn (OrderItem $item): int => $item->order->branch_id))
            ->get(['id', 'product_variant_id', 'branch_id'])
            ->mapWithKeys(fn (BranchStock $stock): array => ["{$stock->product_variant_id}:{$stock->branch_id}" => $stock->id]);

        $units = $items->flatMap(fn (OrderItem $item): array => array_map(fn (array $unit): array => [$item, $unit['variant'], $unit['quantity']], $item->stockUnits()));

        $units->sortBy(fn (array $unit): int => (int) ($stockIds["{$unit[1]->id}:{$unit[0]->order->branch_id}"] ?? PHP_INT_MAX))
            ->each(fn (array $unit) => $move($unit[0], $unit[1], $unit[2], $unit[0]->order->branch));
    }
}
