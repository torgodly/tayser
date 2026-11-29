<?php

declare(strict_types=1);

namespace App\Events\Orders;

use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An order was handed over (docs/domain.md §8.4). The Plans domain listens to create the
 * installment plan and release the order lines' capacity holds (the plan then commits the
 * amount); TayserShare accrues the share of a cash sale.
 */
final class OrderDelivered implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Order $order) {}
}
