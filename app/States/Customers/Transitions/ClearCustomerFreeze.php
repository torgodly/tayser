<?php

declare(strict_types=1);

namespace App\States\Customers\Transitions;

use App\Models\Customer;
use App\States\Customers\Active;
use LogicException;
use Spatie\ModelStates\DefaultTransition;

/**
 * Frozen → the status the freeze interrupted: active, or still suspended when the bank had
 * suspended the customer. Any other target is refused.
 */
final class ClearCustomerFreeze extends DefaultTransition
{
    public function canTransition(): bool
    {
        $customer = $this->customer();

        return $this->newState->getValue() === ($customer->status_before_freeze ?? Active::$name);
    }

    public function handle(): Customer
    {
        $customer = $this->customer();
        $customer->status_before_freeze = null;

        parent::handle();

        return $customer;
    }

    private function customer(): Customer
    {
        return $this->model instanceof Customer ? $this->model : throw new LogicException('Expected a customer.');
    }
}
