<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Actions\Orders\NotifyOrderCustomer;
use App\Contracts\Orders\BankPlanPinning;
use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderItemStatus;
use App\Enums\Orders\OrderMessage;
use App\Enums\Orders\OrderRefusalReason;
use App\Exceptions\Orders\BankUnreachable;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OrderStatus;
use App\States\Orders\OrderStatus\Preparing;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * The merchant's answer to a new order (MW-3.2), whole or partial, by hand or automatically
 * (GS5-07). The bank pins the plan first; then, under the order lock, anything that changed since
 * the order was placed puts it on hold instead (GS5-06), and a staff member is told why. The
 * stock reservation and the capacity hold taken at confirmation stay in place. Once the response
 * window is over the order is refused with `deadline_passed` (the auto-rejection closes it).
 */
final readonly class OrderAcceptance
{
    public function __construct(private BankPlanPinning $pinning, private OrderHolds $holds) {}

    /**
     * @param  class-string<OrderStatus>  $to
     * @param  Closure(Order): void  $decide  applies the decision to the locked order
     */
    public function decide(Order $order, ?User $actor, string $to, Closure $decide): Order
    {
        $pinned = ! ($order->status instanceof NewOrder) || $this->pin($order);

        [$result, $held] = DB::transaction(function () use ($order, $actor, $to, $decide, $pinned): array {
            $locked = OrderLifecycle::lock($order);
            OrderLifecycle::ensureIn($locked, [NewOrder::class], $to);
            ResponseDeadline::ensureOpen($locked);
            $reason = $pinned ? $this->holds->blocker($locked) : OrderHoldReason::BankUnreachable;

            if ($reason !== null) {
                return [$this->holds->hold($locked, $reason, $actor), $reason];
            }

            $decide($locked);

            return [$locked, null];
        });

        if ($held !== null && $actor !== null) {
            throw new OrderRefusal(OrderRefusalReason::OrderOnHold, ['explanation' => $held->explanation()]);
        }

        return $result;
    }

    /**
     * Makes the acceptance final: the open lines are accepted, the sale is posted and the customer
     * is told. Used by the merchant's acceptance, auto-acceptance, and the customer continuing a
     * partly accepted order.
     */
    public static function finalize(Order $order, User|Customer|null $actor, OrderEventType $event): void
    {
        OrderLifecycle::openItems($order)->each(fn (OrderItem $item): bool => $item->forceFill(['status' => OrderItemStatus::Accepted])->save());

        if ($order->accepted_at === null) {
            $order->forceFill([
                'accepted_at' => now(),
                'accepted_by_id' => $actor instanceof User ? $actor->id : null,
                'auto_accepted' => $event === OrderEventType::AutoAccepted,
            ]);
        }

        if ($order->status instanceof Preparing) {
            // Prepared before the customer confirmed the remainder: the status stays, the acceptance becomes final.
            $order->save();
            OrderTimeline::record($order, $event, $actor);
        } else {
            OrderLifecycle::move($order, Accepted::class, $event, $actor);
        }

        OrderLedger::postSale($order);
        NotifyOrderCustomer::run($order->customer->phone, OrderMessage::Accepted, [
            'reference' => (string) $order->reference,
            'store' => $order->merchant->displayName(),
        ]);
    }

    private function pin(Order $order): bool
    {
        if (! $order->isInstallment()) {
            return true;
        }

        try {
            $this->pinning->pin($order);

            return true;
        } catch (BankUnreachable) {
            return false;
        }
    }
}
