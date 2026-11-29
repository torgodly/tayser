<?php

declare(strict_types=1);

namespace App\Data\Orders;

use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\Merchant;
use App\Support\Money\Lyd;

/**
 * One merchant's part of a reviewed cart: the branch it is served from, the plan the customer
 * picked and the priced lines. It becomes one Order (R1.4).
 */
final readonly class PlannedOrder
{
    /**
     * @param  list<PlannedLine>  $lines
     */
    public function __construct(
        public Merchant $merchant,
        public Branch $branch,
        public ?PlanDuration $months,
        public array $lines,
    ) {}

    public function total(): Lyd
    {
        return Lyd::sum(...array_map(fn (PlannedLine $line): Lyd => $line->lineTotal(), $this->lines));
    }

    /**
     * The regular monthly installment of the whole order: the sum of its lines' installments.
     */
    public function monthly(): Lyd
    {
        return Lyd::sum(...array_map(fn (PlannedLine $line): Lyd => $line->monthly(), $this->lines));
    }

    public function hasBundle(): bool
    {
        return array_filter($this->lines, fn (PlannedLine $line): bool => $line->bundle !== null) !== [];
    }

    public function capacityAmount(): Lyd
    {
        return Lyd::sum(...array_map(fn (PlannedLine $line): Lyd => $line->capacityAmount(), $this->lines));
    }
}
