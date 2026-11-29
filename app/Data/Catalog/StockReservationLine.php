<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Models\Branch;
use App\Models\ProductVariant;

/**
 * One line of a multi-item reservation: pieces of a variant at a branch, under the order item's
 * own reference (e.g. `order_item:{public_id}`).
 */
final readonly class StockReservationLine
{
    public function __construct(
        public ProductVariant $variant,
        public Branch $branch,
        public int $quantity,
        public string $reference,
    ) {}
}
