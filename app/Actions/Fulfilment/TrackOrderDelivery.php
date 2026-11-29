<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Models\Customer;
use App\Models\Order;
use App\Support\Fulfilment\DeliveryBoardQuery;
use Illuminate\Auth\Access\AuthorizationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step: follow the delivery (GS6-02 «الزبون يتابع التوصيل»): where the order is, the
 * attempt and its slot, the driver's first name, a failure reason with the time left to choose,
 * and the last day to collect at the branch. Never the driver's phone or store internals.
 */
class TrackOrderDelivery
{
    use AsAction;

    /**
     * @return array<string, mixed>
     */
    public function handle(Customer $customer, Order $order): array
    {
        if ($order->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        $order->load(['latestDelivery.driver', 'cashCollection']);
        $attempt = $order->latestDelivery;

        return [
            'order' => $order->public_id,
            'reference' => $order->reference,
            'status' => $order->status->getValue(),
            'status_label' => $order->status->label(),
            'stage' => DeliveryBoardQuery::tabOf($order)?->value,
            'delivery' => $attempt === null ? null : [
                'attempt_no' => $attempt->attempt_no,
                'status' => $attempt->status->getValue(),
                'status_label' => $attempt->status->label(),
                'scheduled_for' => $attempt->scheduled_for?->toIso8601String(),
                'driver' => $attempt->driver === null ? null : strtok($attempt->driver->name, ' '),
                'failure_reason' => $attempt->failure_reason?->label(),
                'choose_by' => $attempt->customer_choice_by?->toIso8601String(),
                'pickup_by' => $attempt->pickup_by?->toIso8601String(),
            ],
        ];
    }
}
