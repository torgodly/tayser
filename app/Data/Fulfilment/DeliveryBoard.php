<?php

declare(strict_types=1);

namespace App\Data\Fulfilment;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The delivery board (MW-4.0): a count per KPI tab, the attempts that failed today (Tripoli), the
 * cash still with drivers, and one page of rows.
 */
final readonly class DeliveryBoard
{
    /**
     * @param  array<string, int>  $counts  per DeliveryBoardTab value
     * @param  LengthAwarePaginator<int, array<string, mixed>>  $rows
     */
    public function __construct(
        public array $counts,
        public int $failedToday,
        public int $cashWithDriversAmount,
        public LengthAwarePaginator $rows,
    ) {}
}
