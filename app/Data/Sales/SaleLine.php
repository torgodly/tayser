<?php

declare(strict_types=1);

namespace App\Data\Sales;

use App\Models\ProductVariant;

/**
 * One item the seller adds to an in-store cart (MW-1.2 «السلة»), by search or barcode.
 */
final readonly class SaleLine
{
    public function __construct(
        public ProductVariant $variant,
        public int $quantity = 1,
    ) {}
}
