<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Actions\Fulfilment\NotifyFulfilmentCustomer;
use App\Enums\Fulfilment\FulfilmentMessage;
use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderEventType;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\Failed;
use App\States\Fulfilment\DeliveryStatus\Rescheduled;
use App\States\Fulfilment\DeliveryStatus\Returned;
use App\States\Orders\OrderStatus\DeliveryFailed;
use App\States\Orders\OrderStatus\Ready;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\OrderTimeline;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

/**
 * The delivery steps several actions share, inside the caller's transaction with the order row
 * locked first and then the attempt (the Fulfilment lock order). Order statuses move only through
 * the Orders state machine (OrderLifecycle::move).
 */
final class DeliveryFlow
{
    public const int SLOT_MAX_DAYS = 7;

    /**
     * The order's newest attempt, locked; a delivery order that never had one gets attempt 1.
     */
    public static function currentAttempt(Order $order): Delivery
    {
        if ($order->fulfilment !== FulfilmentMethod::Delivery) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::NotDeliveryOrder);
        }

        $attempt = $order->deliveries()->with('driver')->orderByDesc('attempt_no')->lockForUpdate()->first();

        if ($attempt !== null) {
            return $attempt->setRelation('order', $order);
        }

        $attempt = new Delivery;
        $attempt->forceFill(['order_id' => $order->id, 'attempt_no' => 1])->save();

        return $attempt->setRelation('order', $order)->setRelation('driver', null);
    }

    /**
     * A failed attempt gets a second one waiting for a driver, at a slot the store or the
     * customer chose; the order is ready again (MW-4.2 «تمت إعادة الجدولة»).
     */
    public static function reschedule(Order $order, Delivery $failed, ?CarbonImmutable $slot, User|Customer|null $actor): Delivery
    {
        self::ensureFailed($failed);
        self::ensureSlot($slot);

        $failed->forceFill(['customer_choice_by' => null]);
        $failed->status->transitionTo(Rescheduled::class);

        $next = new Delivery;
        $next->forceFill(['order_id' => $order->id, 'attempt_no' => $failed->attempt_no + 1, 'scheduled_for' => $slot])->save();
        OrderLifecycle::move($order, Ready::class, OrderEventType::DeliveryRescheduled, $actor, array_filter(['delivery' => $next->public_id, 'scheduled_for' => $slot?->toIso8601String()]));
        NotifyFulfilmentCustomer::run($order, FulfilmentMessage::Rescheduled);

        return $next;
    }

    /**
     * The order goes back to the branch: after the second failure, by the customer's choice, or
     * because the store has no driver (MW-4.2 «تعذّر التوصيل مرتين»: 3 days to collect).
     */
    public static function returnToBranch(Order $order, Delivery $attempt, User|Customer|null $actor): Delivery
    {
        if (! $attempt->status->canTransitionTo(Returned::class) || ! ($order->status instanceof Ready || $order->status instanceof DeliveryFailed)) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::TransitionNotAllowed, ['status' => $attempt->status->label()]);
        }

        $attempt->forceFill(['returned_at' => now(), 'customer_choice_by' => null, 'pickup_by' => now()->addDays(Delivery::PICKUP_DAYS)]);
        $attempt->status->transitionTo(Returned::class);

        if ($order->status instanceof DeliveryFailed) {
            OrderLifecycle::move($order, Ready::class, OrderEventType::ReturnedToBranch, $actor, ['delivery' => $attempt->public_id]);
        } else {
            OrderTimeline::record($order, OrderEventType::ReturnedToBranch, $actor, ['delivery' => $attempt->public_id]);
        }

        NotifyFulfilmentCustomer::run($order, FulfilmentMessage::ReturnedToBranch);

        return $attempt;
    }

    public static function ensureFailed(Delivery $attempt): void
    {
        if (! $attempt->status instanceof Failed) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::TransitionNotAllowed, ['status' => $attempt->status->label()]);
        }
    }

    private static function ensureSlot(?CarbonImmutable $slot): void
    {
        if ($slot !== null && ($slot->isPast() || $slot->isAfter(Date::now()->addDays(self::SLOT_MAX_DAYS)))) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::SlotInvalid);
        }
    }
}
