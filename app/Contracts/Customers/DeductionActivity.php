<?php

declare(strict_types=1);

namespace App\Contracts\Customers;

use App\Models\Customer;

/**
 * Whether a salary deduction for the customer is in flight right now: a customer cannot be
 * suspended until its result arrives (B3-05). The Deductions domain implements it; until then no
 * deduction ever runs (NoDeductionActivity).
 */
interface DeductionActivity
{
    public function isRunningFor(Customer $customer): bool;
}
