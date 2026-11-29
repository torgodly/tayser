<?php

declare(strict_types=1);

namespace App\States\Customers;

use App\Models\Customer;
use App\States\Customers\Transitions\ClearCustomerFreeze;
use App\States\Customers\Transitions\FreezeCustomer;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * A customer's lifecycle (docs/domain.md §2): registered in the app, under bank review, active or
 * rejected, then possibly suspended by the bank or frozen by Tayser risk. Clearing a freeze returns
 * to the status it interrupted (QA M1).
 *
 * @extends State<Customer>
 */
abstract class CustomerStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Registered::class)
            ->allowTransition([Registered::class, Rejected::class], PendingActivation::class)
            ->allowTransition(PendingActivation::class, Active::class)
            ->allowTransition(PendingActivation::class, Rejected::class)
            ->allowTransition(Active::class, Suspended::class)
            ->allowTransition(Suspended::class, Active::class)
            ->allowTransition([Active::class, Suspended::class], Frozen::class, FreezeCustomer::class)
            ->allowTransition(Frozen::class, Active::class, ClearCustomerFreeze::class)
            ->allowTransition(Frozen::class, Suspended::class, ClearCustomerFreeze::class);
    }

    public function label(): string
    {
        return __('customers.enums.customer_status.'.$this->getValue());
    }

    /**
     * Whether the bank has activated the customer and still lets them buy in installments.
     */
    public function canPurchase(): bool
    {
        return $this instanceof Active;
    }

    /**
     * Statuses that keep a computed monthly capacity: recalculated on salary and policy changes.
     */
    public function keepsCapacity(): bool
    {
        return $this instanceof Active || $this instanceof Suspended || $this instanceof Frozen;
    }
}
