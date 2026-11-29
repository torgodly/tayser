<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Contracts\Orders\BankPlanPinning;
use App\Models\Order;

/**
 * Stand-in until the bank integration pins plans: the capacity hold already protects the amount.
 */
final class NoBankPlanPinning implements BankPlanPinning
{
    public function pin(Order $order): void {}
}
