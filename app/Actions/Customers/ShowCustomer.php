<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Actions\Governance\LoadActiveReveals;
use App\Contracts\Customers\CustomerCapacity;
use App\Data\Customers\CustomerView;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * One customer's profile for their bank or for Tayser, with sensitive values masked unless the
 * viewer opened a reveal window (B-3.1). Merchants are never shown a profile.
 */
class ShowCustomer
{
    use AsAction;

    public function __construct(private readonly CustomerCapacity $capacity) {}

    public function handle(User $viewer, Customer $customer): CustomerView
    {
        Gate::forUser($viewer)->authorize('view', $customer);
        $customer->loadMissing('bank');

        return CustomerView::present($customer, LoadActiveReveals::run($viewer, [$customer]), $this->capacity->available($customer));
    }
}
