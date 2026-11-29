<?php

declare(strict_types=1);

namespace App\States\Fulfilment\DeliveryStatus;

use App\Models\Delivery;
use Spatie\ModelStates\Attributes\AllowTransition;
use Spatie\ModelStates\Attributes\DefaultState;
use Spatie\ModelStates\State;

/**
 * One delivery attempt (R7.3, MW-4.1/4.2): it waits for a driver, is assigned (the driver is
 * texted), leaves with the driver, and ends delivered (the customer's code) or failed. A failed
 * attempt is rescheduled (a second attempt opens) or the order returns to the branch; a waiting
 * or assigned attempt also returns when the customer collects at the branch instead. Unassigning
 * (or suspending the driver) sends an assigned attempt back to waiting.
 *
 * @extends State<Delivery>
 */
#[DefaultState(AwaitingDriver::class)]
#[AllowTransition(AwaitingDriver::class, Assigned::class)]
#[AllowTransition(AwaitingDriver::class, Returned::class)]
#[AllowTransition(Assigned::class, AwaitingDriver::class)]
#[AllowTransition(Assigned::class, WithDriver::class)]
#[AllowTransition(Assigned::class, Returned::class)]
#[AllowTransition(WithDriver::class, Delivered::class)]
#[AllowTransition(WithDriver::class, Failed::class)]
#[AllowTransition(Failed::class, Rescheduled::class)]
#[AllowTransition(Failed::class, Returned::class)]
abstract class DeliveryStatus extends State
{
    public function label(?string $locale = null): string
    {
        return (string) __('fulfilment.enums.delivery_status.'.static::getMorphClass(), [], $locale);
    }

    /**
     * Still waiting for or out with a driver: the attempt that drives the order.
     */
    public function isOpen(): bool
    {
        return $this instanceof AwaitingDriver || $this instanceof Assigned || $this instanceof WithDriver;
    }
}
