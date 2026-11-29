<?php

declare(strict_types=1);

namespace App\Contracts\Orders;

use App\Exceptions\Orders\BankUnreachable;
use App\Models\Order;

/**
 * Locks an installment order's plan at the customer's bank when the merchant accepts it (MW-3.2
 * «تثبيت القسط عند المصرف»). The Plans/Deductions integration binds the real driver; until then
 * nothing needs pinning. When the bank does not answer, acceptance puts the order on hold with the
 * deadline paused (MW-3.4).
 */
interface BankPlanPinning
{
    /**
     * @throws BankUnreachable
     */
    public function pin(Order $order): void;
}
