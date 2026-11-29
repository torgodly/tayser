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
 * Turns a reservation into a sale when the order is handed over: the pieces leave both the
 * quantity and the reserved count, so availability does not change. Called by the Orders and
 * Fulfilment domains; idempotent per reference.
 */
class CommitStock
{
    use AsAction;

    public function handle(ProductVariant $variant, Branch $branch, int $quantity, string $reference): BranchStock
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Commit at least one piece.');
        }

        return StockLedger::move($variant, $branch, StockMovementType::Commit, $quantity, $reference, function (BranchStock $stock, int $outstanding) use ($quantity): int {
            if ($outstanding < $quantity || $stock->reserved < $quantity) {
                throw new CatalogRefusal(CatalogRefusalReason::NothingReserved);
            }

            $stock->reserved -= $quantity;
            $stock->quantity -= $quantity;

            return 0;
        });
    }
}
