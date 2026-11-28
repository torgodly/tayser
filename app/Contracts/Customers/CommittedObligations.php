<?php

declare(strict_types=1);

namespace App\Contracts\Customers;

use App\Models\Customer;
use App\Support\Money\Lyd;

/**
 * The monthly installments a customer already owes on active Tayser plans. The Plans domain
 * implements it; until then nothing is committed (NoCommittedObligations).
 */
interface CommittedObligations
{
    public function monthlyTotal(Customer $customer): Lyd;
}
