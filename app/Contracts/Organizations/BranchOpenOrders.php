<?php

declare(strict_types=1);

namespace App\Contracts\Organizations;

use App\Models\Branch;

/**
 * Whether a branch still has orders to finish (MW-11.1: a branch with open orders cannot be
 * deactivated). The Orders domain binds the real answer; until then no branch has any.
 */
interface BranchOpenOrders
{
    public function hasOpenOrders(Branch $branch): bool;
}
