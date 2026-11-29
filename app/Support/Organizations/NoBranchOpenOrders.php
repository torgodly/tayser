<?php

declare(strict_types=1);

namespace App\Support\Organizations;

use App\Contracts\Organizations\BranchOpenOrders;
use App\Models\Branch;

/**
 * Stand-in until the Orders domain exists: no branch has open orders.
 */
final class NoBranchOpenOrders implements BranchOpenOrders
{
    public function hasOpenOrders(Branch $branch): bool
    {
        return false;
    }
}
