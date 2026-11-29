<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\StockReservationLine;
use App\Models\BranchStock;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Reserves every line of a multi-item order at once, all or nothing (docs/domain.md §8.3). The
 * rows are locked in branch stock id order, whatever the order of the lines, so two orders sharing
 * items can never deadlock. Each line keeps ReserveStock's per-reference idempotency.
 */
class ReserveStockItems
{
    use AsAction;

    /**
     * @param  list<StockReservationLine>  $lines
     * @return list<BranchStock>
     */
    public function handle(array $lines): array
    {
        $stockIds = [];

        foreach ($lines as $index => $line) {
            $stockIds[$index] = (int) (BranchStock::query()->where('product_variant_id', $line->variant->id)
                ->where('branch_id', $line->branch->id)->value('id') ?? PHP_INT_MAX);
        }

        asort($stockIds);

        return DB::transaction(fn (): array => array_map(
            fn (int $index): BranchStock => ReserveStock::run($lines[$index]->variant, $lines[$index]->branch, $lines[$index]->quantity, $lines[$index]->reference),
            array_keys($stockIds),
        ));
    }
}
