<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Enums\Plans\PlanDuration;
use App\Support\Money\Lyd;

/**
 * One installment plan a customer may pick: `months` × `monthly`, with the last installment
 * absorbing the rounding difference so the plan sums to `total` (ADR 0002 §5).
 */
final readonly class PlanOffer
{
    public function __construct(
        public PlanDuration $months,
        public Lyd $monthly,
        public Lyd $last,
        public Lyd $total,
    ) {}

    /**
     * @return array{months: int, monthly_amount: int, last_amount: int, total_amount: int}
     */
    public function toArray(): array
    {
        return [
            'months' => $this->months->value,
            'monthly_amount' => $this->monthly->dirham(),
            'last_amount' => $this->last->dirham(),
            'total_amount' => $this->total->dirham(),
        ];
    }
}
