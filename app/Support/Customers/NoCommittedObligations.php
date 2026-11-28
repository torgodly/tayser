<?php

declare(strict_types=1);

namespace App\Support\Customers;

use App\Contracts\Customers\CommittedObligations;
use App\Models\Customer;
use App\Support\Money\Lyd;

/**
 * Stand-in until the Plans domain exists: no active plan commits any monthly installment.
 */
final class NoCommittedObligations implements CommittedObligations
{
    public function monthlyTotal(Customer $customer): Lyd
    {
        return Lyd::zero();
    }
}
