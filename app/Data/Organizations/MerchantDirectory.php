<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Models\Merchant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Tayser's merchant list (A-3.0): a page of merchants and the KPI strip above it (active stores,
 * applications waiting, suspended stores, the average rate p of active stores in basis points).
 */
final readonly class MerchantDirectory
{
    /**
     * @param  LengthAwarePaginator<int, Merchant>  $merchants
     */
    public function __construct(
        public LengthAwarePaginator $merchants,
        public int $activeCount,
        public int $pendingActivationCount,
        public int $suspendedCount,
        public int $applicationsWaiting,
        public ?int $averageActiveRateBps,
    ) {}
}
