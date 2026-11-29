<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Contracts\Organizations\BranchOpenOrders;
use App\Models\Branch;
use App\States\Orders\OrderStatus\AutoRejected;
use App\States\Orders\OrderStatus\CancelledByCustomer;
use App\States\Orders\OrderStatus\Completed;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Orders\OrderStatus\Rejected;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;

/**
 * A branch's unfinished work (MW-11.1): orders not yet handed over or closed, and in-store sales
 * still waiting for the customer. Such a branch cannot be deactivated.
 */
final class OrdersOfBranch implements BranchOpenOrders
{
    public function hasOpenOrders(Branch $branch): bool
    {
        $finished = [Delivered::$name, Completed::$name, Rejected::$name, AutoRejected::$name, CancelledByCustomer::$name];

        return $branch->orders()->whereNotIn('status', $finished)->exists()
            || $branch->saleSessions()->whereState('status', AwaitingCustomer::class)->exists();
    }
}
