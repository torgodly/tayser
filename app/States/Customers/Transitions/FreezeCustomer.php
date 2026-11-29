<?php

declare(strict_types=1);

namespace App\States\Customers\Transitions;

use App\Models\Customer;
use LogicException;
use Spatie\ModelStates\DefaultTransition;

/**
 * Active or suspended → frozen (Tayser risk): remembers the status it interrupts, so clearing
 * the freeze returns there instead of lifting a bank suspension.
 */
final class FreezeCustomer extends DefaultTransition
{
    public function handle(): Customer
    {
        $customer = $this->customer();
        $customer->status_before_freeze = $customer->status->getValue();

        parent::handle();

        return $customer;
    }

    private function customer(): Customer
    {
        return $this->model instanceof Customer ? $this->model : throw new LogicException('Expected a customer.');
    }
}
