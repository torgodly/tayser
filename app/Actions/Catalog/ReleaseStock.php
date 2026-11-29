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
 * Gives reserved pieces back when an accepted order is rejected, cancelled or expires
 * (docs/domain.md §8.3). Called by the Orders domain; idempotent per reference, and never more than
 * that reference still holds reserved.
 */
class ReleaseStock
{
    use AsAction;

    public function handle(ProductVariant $variant, Branch $branch, int $quantity, string $reference): BranchStock
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Release at least one piece.');
        }

        return StockLedger::move($variant, $branch, StockMovementType::Release, $quantity, $reference, function (BranchStock $stock, int $outstanding) use ($quantity): int {
            if ($outstanding < $quantity || $stock->reserved < $quantity) {
                throw new CatalogRefusal(CatalogRefusalReason::NothingReserved);
            }

            $before = $stock->available();
            $stock->reserved -= $quantity;

            return $stock->available() - $before;
        });
    }
}
