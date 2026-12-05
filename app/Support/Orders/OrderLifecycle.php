<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Actions\Customers\ReleaseCustomerCapacity;
use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderItemStatus;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\OrderStatus;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Preparing;
use App\Support\Customers\LockedCustomer;
use Illuminate\Support\Collection;

/**
 * The steps every order transition shares: lock the customer, then the order row (the Orders lock
 * order: checkout or sale session → customer → orders → stock rows by id), move it through the
 * state machine or refuse an illegal move, record the timeline, and give back stock and capacity
 * when it closes before delivery (docs/domain.md §8.3).
 */
final class OrderLifecycle
{
    /**
     * The order, locked for the rest of the transaction with its customer, and with what
     * transitions need. The customer is locked first (an order never changes customer), so an
     * acceptance, a release and a new placement for the same customer queue on the customer row
     * instead of locking it and the order in opposite orders; capacity checks read it locked.
     */
    public static function lock(Order $order): Order
    {
        $customer = LockedCustomer::lock((int) Order::query()->whereKey($order->id)->value('customer_id'));
        $locked = Order::query()->with(['merchant', 'branch', 'items.variant.product', 'items.components.variant.product'])->lockForUpdate()->findOrFail($order->id);
        $locked->setRelation('customer', $customer);
        $locked->items->each(fn (OrderItem $item): OrderItem => $item->setRelation('order', $locked));

        return $locked;
    }

    /**
     * @param  class-string<OrderStatus>  $to
     * @param  list<class-string<OrderStatus>>  $from
     */
    public static function ensureIn(Order $order, array $from, string $to): void
    {
        $inAllowed = array_filter($from, fn (string $state): bool => $order->status instanceof $state) !== [];

        if (! $inAllowed || ! $order->status->canTransitionTo($to)) {
            throw new OrderRefusal(OrderRefusalReason::TransitionNotAllowed, ['status' => $order->status->label()]);
        }
    }

    /**
     * A partly accepted order the customer has not answered yet: still partially rejected, or in
     * preparation with the decision pending (the operations setting `prepare_before_customer_confirms`).
     */
    public static function ensureAwaitingCustomer(Order $order): void
    {
        $preparing = $order->status instanceof Preparing && $order->customer_decision_by !== null;

        if (! $preparing) {
            self::ensureIn($order, [PartiallyRejected::class], Accepted::class);
        }
    }

    /**
     * Nothing leaves the store before the customer confirmed a partial acceptance (the sale is
     * posted then).
     */
    public static function ensureCustomerConfirmed(Order $order): void
    {
        if ($order->customer_decision_by !== null) {
            throw new OrderRefusal(OrderRefusalReason::TransitionNotAllowed, ['status' => $order->status->label()]);
        }
    }

    /**
     * @param  class-string<OrderStatus>  $to
     * @param  array<string, mixed>  $payload
     */
    public static function move(Order $order, string $to, OrderEventType $event, User|Customer|null $actor, array $payload = []): Order
    {
        if (! $order->status->canTransitionTo($to)) {
            throw new OrderRefusal(OrderRefusalReason::TransitionNotAllowed, ['status' => $order->status->label()]);
        }

        $order->status->transitionTo($to);
        OrderTimeline::record($order, $event, $actor, $payload);

        return $order;
    }

    /**
     * Closes the order before delivery: rejected, auto-rejected or cancelled. Every line still
     * holding stock or capacity releases it, and a posted sale is reversed.
     *
     * @param  class-string<OrderStatus>  $to
     */
    public static function close(Order $order, string $to, OrderEventType $event, User|Customer|null $actor, ?OrderRejectionReason $reason = null, ?string $note = null): Order
    {
        $open = self::openItems($order);
        $order->forceFill(['rejection_reason' => $reason, 'rejection_note' => $note, 'closed_at' => now(), 'held_from' => null]);
        self::move($order, $to, $event, $actor, array_filter(['reason' => $reason?->value, 'note' => $note]));

        self::release($open);
        $open->each(fn (OrderItem $item): bool => $item->forceFill(['status' => OrderItemStatus::Rejected, 'rejection_reason' => $reason])->save());
        OrderLedger::reverseSale($order, $actor instanceof User ? $actor : null);

        return $order;
    }

    /**
     * Gives back the lines' capacity and stock, capacity first (the lock order).
     *
     * @param  Collection<int, OrderItem>  $items
     */
    public static function release(Collection $items): void
    {
        $items->each(fn (OrderItem $item) => ReleaseCustomerCapacity::run($item));
        OrderStock::release($items);
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public static function openItems(Order $order): Collection
    {
        return $order->items->reject(fn (OrderItem $item): bool => $item->isRejected())->values();
    }
}
