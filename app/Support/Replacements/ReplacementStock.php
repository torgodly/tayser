<?php

declare(strict_types=1);

namespace App\Support\Replacements;

use App\Actions\Catalog\CommitStock;
use App\Actions\Catalog\ReserveStock;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Organizations\BranchStatus;
use App\Enums\Replacements\ReplacementRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\ReplacementRequest;

/**
 * The replacement piece through the Catalog stock API (ADR 0006 Catalog §10 and Replacements): one piece of the
 * same variant is reserved at confirmation, from the request's branch or another active branch of the store, and
 * committed at the handover, under the request's own reference (`replacement:{public_id}@{branch_id}`), so both are
 * idempotent. The defective piece is not put back on sale: it stays with the store for its supplier.
 */
final class ReplacementStock
{
    public static function reference(ReplacementRequest $request, Branch $branch): string
    {
        return "replacement:{$request->public_id}@{$branch->id}";
    }

    /**
     * Reserves the piece at `$branch`; called with the request locked (the lock order: request, then stock row).
     */
    public static function reserve(ReplacementRequest $request, Branch $branch): string
    {
        if ($branch->merchant_id !== $request->merchant_id || $branch->status !== BranchStatus::Active) {
            throw new ReplacementRefusal(ReplacementRefusalReason::BranchNotEligible);
        }

        $reference = self::reference($request, $branch);

        try {
            ReserveStock::run($request->variant, $branch, 1, $reference);
        } catch (CatalogRefusal $refusal) {
            if ($refusal->reason !== CatalogRefusalReason::InsufficientStock) {
                throw $refusal;
            }

            throw new ReplacementRefusal(ReplacementRefusalReason::NoReplacementInBranch, ['branch' => $branch->name]);
        }

        return $reference;
    }

    public static function commit(ReplacementRequest $request): void
    {
        $branch = $request->replacementBranch ?? $request->branch;
        CommitStock::run($request->variant, $branch, 1, (string) $request->stock_reference);
    }

    /**
     * Pieces of the variant available at a branch right now (switched-off stock counts none).
     */
    public static function available(ReplacementRequest $request, Branch $branch): int
    {
        return BranchStock::query()->where('product_variant_id', $request->product_variant_id)->whereBelongsTo($branch)->first()?->available() ?? 0;
    }
}
