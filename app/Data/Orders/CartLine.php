<?php

declare(strict_types=1);

namespace App\Data\Orders;

use App\Models\Branch;
use App\Models\ProductVariant;
use App\Support\Money\Lyd;

/**
 * One cart line as the customer saw it: the variant, the branch it is picked up or sent from,
 * the quantity and the unit price shown (to detect a price change, GS3-05).
 */
final readonly class CartLine
{
    public const int MAX_QUANTITY = 10;

    public function __construct(
        public ProductVariant $variant,
        public Branch $branch,
        public int $quantity,
        public Lyd $shownUnitPrice,
    ) {}

    /**
     * @return array{variant_id: int, branch_id: int, quantity: int, unit_amount: int}
     */
    public function toStored(): array
    {
        return [
            'variant_id' => $this->variant->id,
            'branch_id' => $this->branch->id,
            'quantity' => $this->quantity,
            'unit_amount' => $this->shownUnitPrice->dirham(),
        ];
    }
}
