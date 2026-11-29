<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Models\Category;
use App\Support\Money\Lyd;

/**
 * One category of the merchant's profit and loss (MW-7.4): revenue actually collected (installments
 * transferred and cash sales delivered, customer amounts), the cost of those goods from the products'
 * cost prices, Tayser's share, and the net. `missingCostProducts` counts products sold without a cost
 * price, which makes the cost and net approximate. A null category gathers sources the report cannot
 * trace to an order line.
 */
final readonly class ProfitAndLossLine
{
    public function __construct(
        public ?Category $category,
        public Lyd $revenue,
        public Lyd $cost,
        public Lyd $share,
        public int $missingCostProducts,
    ) {}

    public function net(): Lyd
    {
        return $this->revenue->minus($this->cost)->minus($this->share);
    }
}
