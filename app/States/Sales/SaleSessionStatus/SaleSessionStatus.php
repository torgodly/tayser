<?php

declare(strict_types=1);

namespace App\States\Sales\SaleSessionStatus;

use App\Models\SaleSession;
use Spatie\ModelStates\Attributes\AllowTransition;
use Spatie\ModelStates\Attributes\DefaultState;
use Spatie\ModelStates\State;

/**
 * An in-store sale (MW-1.2): the seller's cart goes to the customer's app once a linked customer
 * is within their limit; the customer confirms or declines within 30 minutes, or it expires. The
 * seller may cancel until the customer confirms; a declined cart can be edited and sent again.
 *
 * @extends State<SaleSession>
 */
#[DefaultState(Cart::class)]
#[AllowTransition(Cart::class, AwaitingCustomer::class)]
#[AllowTransition(Cart::class, Cancelled::class)]
#[AllowTransition(AwaitingCustomer::class, Confirmed::class)]
#[AllowTransition(AwaitingCustomer::class, Expired::class)]
#[AllowTransition(AwaitingCustomer::class, RejectedByCustomer::class)]
#[AllowTransition(AwaitingCustomer::class, Cancelled::class)]
#[AllowTransition(RejectedByCustomer::class, Cart::class)]
#[AllowTransition(RejectedByCustomer::class, Cancelled::class)]
abstract class SaleSessionStatus extends State
{
    public function label(?string $locale = null): string
    {
        return (string) __('orders.enums.sale_session_status.'.static::getMorphClass(), [], $locale);
    }

    public function isOpen(): bool
    {
        return $this instanceof Cart || $this instanceof AwaitingCustomer || $this instanceof RejectedByCustomer;
    }
}
