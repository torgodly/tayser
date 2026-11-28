<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\StockMovementType;
use App\Events\Catalog\ProductRestocked;
use App\Events\Catalog\ProductSoldOut;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * The one place that changes stock. Each change locks the branch stock row, records a movement
 * keyed by the caller's reference (the same type and reference again changes nothing), and
 * announces when the product as a whole sells out or comes back.
 */
final class StockLedger
{
    /**
     * Applies `$change` to the locked row; it returns the signed change in available pieces.
     *
     * @param  Closure(BranchStock): int  $change
     */
    public static function move(
        ProductVariant $variant,
        Branch $branch,
        StockMovementType $type,
        int $quantity,
        string $reference,
        Closure $change,
        ?User $actor = null,
    ): BranchStock {
        return DB::transaction(function () use ($variant, $branch, $type, $quantity, $reference, $change, $actor): BranchStock {
            $stock = self::lockedRow($variant, $branch, $type);

            if ($stock->movements()->where('type', $type)->where('reference', $reference)->exists()) {
                return $stock;
            }

            $availableDelta = $change($stock);
            $stock->save();

            $movement = new StockMovement(['type' => $type, 'quantity' => $quantity, 'reference' => $reference]);
            $movement->actor()->associate($actor);
            $stock->movements()->save($movement);

            self::announce($variant->product_id, $availableDelta);

            return $stock;
        });
    }

    /**
     * Available pieces of a product across all its variants and branches.
     */
    public static function productAvailable(int $productId): int
    {
        return (int) BranchStock::query()
            ->whereHas('variant', fn ($variants) => $variants->where('product_id', $productId))
            ->sum(DB::raw('case when is_available and quantity > reserved then quantity - reserved else 0 end'));
    }

    private static function lockedRow(ProductVariant $variant, Branch $branch, StockMovementType $type): BranchStock
    {
        $query = BranchStock::query()->where('product_variant_id', $variant->id)->where('branch_id', $branch->id);

        if ($type === StockMovementType::Adjust && ! $query->clone()->exists()) {
            $stock = new BranchStock;
            $stock->variant()->associate($variant);
            $stock->branch()->associate($branch)->save();
        }

        return $query->lockForUpdate()->first()
            ?? throw new CatalogRefusal(CatalogRefusalReason::InsufficientStock, ['available' => 0]);
    }

    private static function announce(int $productId, int $availableDelta): void
    {
        if ($availableDelta === 0) {
            return;
        }

        $after = self::productAvailable($productId);
        $before = $after - $availableDelta;

        if ($before > 0 && $after === 0) {
            ProductSoldOut::dispatch(Product::query()->findOrFail($productId));
        } elseif ($before <= 0 && $after > 0) {
            ProductRestocked::dispatch(Product::query()->findOrFail($productId));
        }
    }
}
