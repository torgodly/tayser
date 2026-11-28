<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\StockMovementType;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\ProductVariant;
use App\Support\Catalog\StockLedger;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Holds pieces of a variant at a branch for an accepted order (docs/domain.md §8.3). Called by
 * the Orders domain inside its own transaction; the row is locked, so two orders can never
 * reserve the same last piece. Idempotent per reference (e.g. `order_item:{public_id}`).
 */
class ReserveStock
{
    use AsAction;

    public function handle(ProductVariant $variant, Branch $branch, int $quantity, string $reference): BranchStock
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Reserve at least one piece.');
        }

        return StockLedger::move($variant, $branch, StockMovementType::Reserve, $quantity, $reference, function (BranchStock $stock) use ($quantity): int {
            if ($stock->available() < $quantity) {
                throw new CatalogRefusal(CatalogRefusalReason::InsufficientStock, ['available' => $stock->available()]);
            }

            $stock->reserved += $quantity;

            return -$quantity;
        });
    }
}
