<?php

declare(strict_types=1);

namespace App\Data\Transfers;

use App\Models\AccountChangeRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The account-change queue (B-6.2, A-3.3): a page of requests and the KPI counts above it.
 */
final readonly class AccountChangeQueue
{
    /**
     * @param  LengthAwarePaginator<int, AccountChangeRequest>  $requests
     */
    public function __construct(
        public LengthAwarePaginator $requests,
        public int $awaitingBank,
        public int $awaitingTayser,
        public int $confirmedThisMonth,
        public int $rejectedThisMonth,
    ) {}
}
