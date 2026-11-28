<?php

declare(strict_types=1);

namespace App\Events\Customers;

use App\Enums\Customers\CustomerSuspensionReason;
use App\Models\Customer;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A bank suspended a customer (GS11-03). The Orders domain listens to cancel the customer's open
 * merchant orders and notify everyone (B-3.3); existing installments keep being deducted.
 */
final class CustomerSuspended implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Customer $customer, public readonly CustomerSuspensionReason $reason) {}
}
