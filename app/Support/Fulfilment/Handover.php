<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Actions\Orders\MarkOrderDelivered;
use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Orders\OrderEventType;
use App\Models\CashCollection;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\Delivered;
use App\States\Fulfilment\DeliveryStatus\Returned;
use App\States\Fulfilment\DeliveryStatus\WithDriver as DeliveryWithDriver;
use App\States\Orders\OrderStatus\DeliveryFailed;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\WithDriver;
use App\Support\Orders\OrderLifecycle;

/**
 * Completes a handover proven by the customer's code (docs/domain.md §8.4), inside the caller's
 * transaction with the order locked. With the driver, the attempt is delivered and the driver
 * holds the cash of a cash order; at the branch, an open attempt closes as returned and the
 * branch takes the cash. The Orders contract `MarkOrderDelivered` then commits the stock, posts
 * the delivery and dispatches OrderDelivered; the cash entry is posted here.
 */
final class Handover
{
    public static function complete(Order $order, User $actor): Order
    {
        $attempt = $order->deliveries()->with('driver')->orderByDesc('attempt_no')->lockForUpdate()->first();
        $driver = null;

        if ($order->status instanceof WithDriver && $attempt?->status instanceof DeliveryWithDriver) {
            $attempt->forceFill(['delivered_at' => now()]);
            $attempt->status->transitionTo(Delivered::class);
            $driver = $attempt->driver;
        } else {
            self::closeAtBranch($order, $attempt, $actor);
        }

        $delivered = MarkOrderDelivered::run($order, $actor);

        if (! $delivered->isInstallment()) {
            self::openCash($delivered, $driver, $actor);
        }

        FulfilmentAudit::order(AuditEvent::OrderHandedOver, $actor, $delivered, array_filter(['driver' => $driver?->public_id, 'attempt' => $attempt?->public_id]));

        return $delivered;
    }

    /**
     * The customer collects at the branch: a waiting or assigned attempt ends as returned, and a
     * failed delivery awaiting the customer's choice counts as choosing the branch.
     */
    private static function closeAtBranch(Order $order, ?Delivery $attempt, User $actor): void
    {
        if ($order->status instanceof DeliveryFailed) {
            OrderLifecycle::move($order, Ready::class, OrderEventType::ReturnedToBranch, $actor);
        }

        if ($attempt !== null && $attempt->status->canTransitionTo(Returned::class)) {
            $attempt->forceFill(['returned_at' => now(), 'customer_choice_by' => null]);
            $attempt->status->transitionTo(Returned::class);
        }
    }

    private static function openCash(Order $order, ?Driver $driver, User $actor): void
    {
        $collection = new CashCollection;
        $collection->forceFill([
            'order_id' => $order->id,
            'merchant_id' => $order->merchant_id,
            'branch_id' => $order->branch_id,
            'driver_id' => $driver?->id,
            'expected_amount' => $order->total_amount,
            'status' => $driver === null ? CashCollectionStatus::Received : CashCollectionStatus::AwaitingCash,
            'collected_at' => now(),
            'received_amount' => $driver === null ? $order->total_amount : null,
            'shortfall_amount' => $driver === null ? 0 : null,
            'surplus_amount' => $driver === null ? 0 : null,
            'received_at' => $driver === null ? now() : null,
            'received_by_id' => $driver === null ? $actor->id : null,
        ])->save();
        $collection->setRelation('driver', $driver)->setRelation('merchant', $order->merchant)->setRelation('order', $order);

        CashLedger::collected($collection);
    }
}
