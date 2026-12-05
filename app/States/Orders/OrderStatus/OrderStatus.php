<?php

declare(strict_types=1);

namespace App\States\Orders\OrderStatus;

use App\Models\Order;
use App\States\Orders\Transitions\CancelBeforeCustomerConfirmed;
use App\States\Orders\Transitions\PrepareBeforeCustomerConfirms;
use Spatie\ModelStates\Attributes\AllowTransition;
use Spatie\ModelStates\Attributes\DefaultState;
use Spatie\ModelStates\State;

/**
 * An order's lifecycle (docs/domain.md §4, MW-3): the merchant answers a new order within the
 * window (accept, partly accept, reject, or the system auto-rejects), prepares it and marks it
 * ready; Fulfilment hands it over. A change before acceptance puts it on hold (GS5-06), and
 * resuming returns it to the status it was held from. Preparing a partly accepted order before the
 * customer confirms it is behind the operations setting `prepare_before_customer_confirms` (MW-3.2, owner decision).
 *
 * @extends State<Order>
 */
#[DefaultState(NewOrder::class)]
#[AllowTransition(NewOrder::class, Accepted::class)]
#[AllowTransition(NewOrder::class, PartiallyRejected::class)]
#[AllowTransition(NewOrder::class, Rejected::class)]
#[AllowTransition(NewOrder::class, AutoRejected::class)]
#[AllowTransition(NewOrder::class, CancelledByCustomer::class)]
#[AllowTransition(NewOrder::class, OnHold::class)]
#[AllowTransition(PartiallyRejected::class, Accepted::class)]
#[AllowTransition(PartiallyRejected::class, CancelledByCustomer::class)]
#[AllowTransition(PartiallyRejected::class, OnHold::class)]
#[AllowTransition(PartiallyRejected::class, Preparing::class, PrepareBeforeCustomerConfirms::class)]
#[AllowTransition(Accepted::class, Preparing::class)]
#[AllowTransition(Accepted::class, Ready::class)]
#[AllowTransition(Accepted::class, OnHold::class)]
#[AllowTransition(Preparing::class, Ready::class)]
#[AllowTransition(Preparing::class, OnHold::class)]
#[AllowTransition(Preparing::class, CancelledByCustomer::class, CancelBeforeCustomerConfirmed::class)]
#[AllowTransition(Ready::class, WithDriver::class)]
#[AllowTransition(Ready::class, Delivered::class)]
#[AllowTransition(Ready::class, OnHold::class)]
#[AllowTransition(WithDriver::class, Delivered::class)]
#[AllowTransition(WithDriver::class, DeliveryFailed::class)]
#[AllowTransition(DeliveryFailed::class, WithDriver::class)]
#[AllowTransition(DeliveryFailed::class, Ready::class)]
#[AllowTransition(Delivered::class, Completed::class)]
#[AllowTransition(OnHold::class, NewOrder::class)]
#[AllowTransition(OnHold::class, PartiallyRejected::class)]
#[AllowTransition(OnHold::class, Accepted::class)]
#[AllowTransition(OnHold::class, Preparing::class)]
#[AllowTransition(OnHold::class, Ready::class)]
#[AllowTransition(OnHold::class, Rejected::class)]
#[AllowTransition(OnHold::class, AutoRejected::class)]
#[AllowTransition(OnHold::class, CancelledByCustomer::class)]
abstract class OrderStatus extends State
{
    public function label(?string $locale = null): string
    {
        return (string) __('orders.enums.order_status.'.static::getMorphClass(), [], $locale);
    }

    /**
     * The state class stored under a status name, e.g. the status an order was held from.
     *
     * @return class-string<self>|null
     */
    public static function named(string $name): ?string
    {
        $states = [
            NewOrder::class, Accepted::class, Preparing::class, Ready::class, WithDriver::class, Delivered::class,
            Completed::class, Rejected::class, PartiallyRejected::class, AutoRejected::class, CancelledByCustomer::class,
            OnHold::class, DeliveryFailed::class,
        ];

        foreach ($states as $state) {
            if ($state::$name === $name) {
                return $state;
            }
        }

        return null;
    }

    /**
     * Rejected, auto-rejected, cancelled or completed: nothing more happens to the order.
     */
    public function isClosed(): bool
    {
        return $this instanceof Rejected || $this instanceof AutoRejected
            || $this instanceof CancelledByCustomer || $this instanceof Completed;
    }

    /**
     * Accepted and on its way to the customer, before the handover.
     */
    public function isInProgress(): bool
    {
        return $this instanceof Accepted || $this instanceof Preparing || $this instanceof Ready
            || $this instanceof WithDriver || $this instanceof DeliveryFailed;
    }
}
