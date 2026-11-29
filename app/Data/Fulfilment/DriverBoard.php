<?php

declare(strict_types=1);

namespace App\Data\Fulfilment;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The driver registry page (MW-4.4): active drivers (assignable), drivers out with orders now,
 * suspended drivers, the cash in drivers' custody not yet handed to a branch, and a page of
 * drivers with their load and cash.
 */
final readonly class DriverBoard
{
    /**
     * @param  LengthAwarePaginator<int, array<string, mixed>>  $rows
     */
    public function __construct(
        public int $active,
        public int $withOrders,
        public int $suspended,
        public int $cashInCustodyAmount,
        public LengthAwarePaginator $rows,
    ) {}
}
