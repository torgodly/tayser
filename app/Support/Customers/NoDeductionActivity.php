<?php

declare(strict_types=1);

namespace App\Support\Customers;

use App\Contracts\Customers\DeductionActivity;
use App\Models\Customer;

/**
 * Stand-in until the Deductions domain exists: no deduction is ever in flight.
 */
final class NoDeductionActivity implements DeductionActivity
{
    public function isRunningFor(Customer $customer): bool
    {
        return false;
    }
}
