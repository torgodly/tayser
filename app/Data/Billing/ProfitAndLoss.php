<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * The merchant's profit and loss over a period of Tripoli days (MW-7.4): per category and in total,
 * net = collected revenue − cost of goods − Tayser's share. Approximate when a sold product has no
 * cost price («سعر تكلفة ناقص»).
 */
final readonly class ProfitAndLoss
{
    /**
     * @param  list<ProfitAndLossLine>  $lines
     */
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $until,
        public array $lines,
    ) {}

    public function revenue(): Lyd
    {
        return Lyd::sum(...array_map(fn (ProfitAndLossLine $line): Lyd => $line->revenue, $this->lines));
    }

    public function cost(): Lyd
    {
        return Lyd::sum(...array_map(fn (ProfitAndLossLine $line): Lyd => $line->cost, $this->lines));
    }

    public function share(): Lyd
    {
        return Lyd::sum(...array_map(fn (ProfitAndLossLine $line): Lyd => $line->share, $this->lines));
    }

    public function net(): Lyd
    {
        return $this->revenue()->minus($this->cost())->minus($this->share());
    }

    public function isApproximate(): bool
    {
        return array_any($this->lines, fn (ProfitAndLossLine $line): bool => $line->missingCostProducts > 0);
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }
}
