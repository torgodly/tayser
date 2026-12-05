<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Models\Order;
use Carbon\CarbonImmutable;

/**
 * Dates a demo delivery's steps, which the actions stamp with the seeding moment, to a realistic shift: assigned,
 * out, delivered or failed, returned, the cash received, with the deadlines that follow from them (the customer's
 * 24 hours after a failure, 3 days to collect after a return) and the timeline events of each step.
 */
trait DatesDemoDeliveries
{
    /** The timeline events that move with each delivery step. */
    private const array DELIVERY_EVENT_STEPS = [
        'driver_assigned' => 'assigned_at', 'handed_to_driver' => 'dispatched_at', 'delivery_failed' => 'failed_at',
        'delivered' => 'delivered_at', 'returned_to_branch' => 'returned_at', 'cash_received' => 'received_at',
    ];

    /** The attempt's own steps. */
    private const array ATTEMPT_STEPS = ['assigned_at', 'dispatched_at', 'failed_at', 'delivered_at', 'returned_at'];

    /**
     * @param  array<'assigned_at'|'dispatched_at'|'failed_at'|'delivered_at'|'returned_at'|'received_at', CarbonImmutable>  $moments
     */
    private function datedDelivery(Order $order, array $moments): void
    {
        $at = fn (string $step): ?string => isset($moments[$step]) ? $moments[$step]->utc()->toDateTimeString() : null;
        $steps = array_values(array_intersect_key($moments, array_flip(self::ATTEMPT_STEPS)));
        $attempt = $order->deliveries()->orderByDesc('attempt_no')->first();

        if ($attempt !== null && $steps !== []) {
            $attempt->newQuery()->whereKey($attempt->id)->update(array_filter([
                'assigned_at' => $at('assigned_at'),
                'sms_sent_at' => $attempt->sms_sent_at === null ? null : $at('assigned_at'),
                'dispatched_at' => $at('dispatched_at'),
                'failed_at' => $at('failed_at'),
                'customer_choice_by' => isset($moments['failed_at']) ? $moments['failed_at']->addDay()->utc()->toDateTimeString() : null,
                'delivered_at' => $at('delivered_at'),
                'returned_at' => $at('returned_at'),
                'pickup_by' => isset($moments['returned_at']) ? $moments['returned_at']->addDays(3)->utc()->toDateTimeString() : null,
                'created_at' => min($steps)->utc()->toDateTimeString(),
                'updated_at' => max($steps)->utc()->toDateTimeString(),
            ]));
        }

        if (isset($moments['delivered_at'])) {
            $order->newQuery()->whereKey($order->id)->update(['delivered_at' => $at('delivered_at')]);
            $cash = $order->cashCollection()->first();
            $cash?->newQuery()->whereKey($cash->id)->update(array_filter([
                'collected_at' => $at('delivered_at'),
                'received_at' => $at('received_at') ?? ($cash->driver_id === null ? $at('delivered_at') : null),
            ]));
        }

        foreach (self::DELIVERY_EVENT_STEPS as $type => $step) {
            if (isset($moments[$step])) {
                $order->events()->where('type', $type)->update(['created_at' => $at($step)]);
            }
        }
    }
}
