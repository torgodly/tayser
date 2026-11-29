<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Actions\Orders\NotifyOrderCustomer;
use App\Actions\Orders\NotifyOrderTeam;
use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderMessage;
use App\Enums\Orders\OrderNotice;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Organizations\MerchantStatus;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\States\Catalog\ProductStatus\Published;
use App\States\Customers\Frozen;
use App\States\Orders\OrderStatus\OnHold;
use App\States\Orders\OrderStatus\OrderStatus;
use App\Support\Money\Lyd;

/**
 * Something changed before the order could go on (GS5-06, MW-3.4): the customer's capacity, the
 * customer's standing, the store or a product no longer on sale, the stock, or the bank. The order waits on hold, both sides are told why,
 * and it resumes into the status it was held from once the cause is gone. Only an unreachable
 * bank pauses the response deadline; resuming moves the deadline by the pause.
 */
final readonly class OrderHolds
{
    public function __construct(private OrderCapacity $capacity) {}

    /**
     * What blocks the order now, most serious first; null when nothing does.
     */
    public function blocker(Order $order): ?OrderHoldReason
    {
        $customer = $order->customer;

        $blocked = $order->isInstallment() ? ! $customer->canPurchase() : $customer->status instanceof Frozen;

        if ($blocked) {
            return OrderHoldReason::CustomerSuspended;
        }

        if ($order->isInstallment() && $this->capacity->overcommitment($customer)->isGreaterThan(Lyd::zero())) {
            return OrderHoldReason::CapacityChanged;
        }

        $notOnSale = ResponseDeadline::awaitsResponse($order) ? self::notOnSale($order) : null;

        if ($notOnSale !== null) {
            return $notOnSale;
        }

        return OrderStock::allAvailable(OrderLifecycle::openItems($order), $order->branch) ? null : OrderHoldReason::OutOfStock;
    }

    /**
     * Before acceptance only: why the order is no longer on sale. Tayser suspended the store
     * (onboarding), the store may not sell on installments until it pays Tayser's share (billing,
     * installment orders only), or an open line's product is unpublished or hidden by Tayser. An
     * accepted sale is not undone by it.
     */
    private static function notOnSale(Order $order): ?OrderHoldReason
    {
        $merchant = $order->merchant;

        return match (true) {
            $merchant->status === MerchantStatus::Suspended => OrderHoldReason::StoreSuspended,
            ! $merchant->isActive() => OrderHoldReason::NotOnSale,
            $order->isInstallment() && ! $merchant->sellsOnInstallments() => OrderHoldReason::InstallmentSellingSuspended,
            OrderLifecycle::openItems($order)->every(fn (OrderItem $item): bool => $item->variant->product->status instanceof Published
                && $item->variant->product->hidden_by_tayser_at === null) => null,
            default => OrderHoldReason::NotOnSale,
        };
    }

    public function hold(Order $order, OrderHoldReason $reason, User|Customer|null $actor = null): Order
    {
        if ($order->status instanceof OnHold) {
            return $order;
        }

        $order->forceFill([
            'held_from' => $order->status->getValue(),
            'hold_reason' => $reason,
            'deadline_paused_at' => $reason->pausesDeadline() ? now() : null,
        ]);
        OrderLifecycle::move($order, OnHold::class, OrderEventType::PutOnHold, $actor, ['reason' => $reason->value]);

        NotifyOrderTeam::run($order, OrderNotice::OrderOnHold);
        NotifyOrderCustomer::run($order->customer->phone, OrderMessage::OnHold, [
            'reference' => (string) $order->reference,
            'reason' => $reason->explanation('ar'),
        ]);

        return $order;
    }

    public function resume(Order $order, ?User $actor): Order
    {
        if (! $order->status instanceof OnHold || $order->held_from === null || $order->hold_reason === null) {
            throw new OrderRefusal(OrderRefusalReason::TransitionNotAllowed, ['status' => $order->status->label()]);
        }

        $cause = $order->hold_reason;
        $blocker = $cause === OrderHoldReason::BankUnreachable ? null : $this->blocker($order);

        if ($blocker !== null) {
            throw new OrderRefusal(OrderRefusalReason::HoldNotCleared, ['explanation' => $blocker->explanation()]);
        }

        $respondBy = $order->deadline_paused_at === null ? $order->respond_by : $order->respond_by->addSeconds((int) $order->deadline_paused_at->diffInSeconds(now()));
        $to = OrderStatus::named($order->held_from) ?? throw new OrderRefusal(OrderRefusalReason::TransitionNotAllowed, ['status' => $order->status->label()]);
        $order->forceFill(['held_from' => null, 'hold_reason' => null, 'deadline_paused_at' => null, 'respond_by' => $respondBy]);

        return OrderLifecycle::move($order, $to, OrderEventType::Resumed, $actor, ['reason' => $cause->value]);
    }
}
