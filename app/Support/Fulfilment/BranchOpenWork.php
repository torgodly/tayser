<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Contracts\Organizations\BranchOpenOrders;
use App\Enums\Fulfilment\CashCollectionStatus;
use App\Models\Branch;
use App\Support\Orders\OrdersOfBranch;

/**
 * A branch's unfinished work before it may close (MW-11.1): the Orders domain's open orders and
 * sales (which include every open delivery attempt, since its order is not delivered yet), plus
 * cash of delivered orders still with a driver, which only the branch can receive. Installment
 * plans do not keep a branch open: they belong to the store, and deductions and transfers go on.
 */
final readonly class BranchOpenWork implements BranchOpenOrders
{
    public function __construct(private OrdersOfBranch $orders) {}

    public function hasOpenOrders(Branch $branch): bool
    {
        return $this->orders->hasOpenOrders($branch)
            || $branch->cashCollections()->where('status', CashCollectionStatus::AwaitingCash)->exists();
    }
}
