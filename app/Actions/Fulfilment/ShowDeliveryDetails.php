<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Organizations\OrganizationType;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Support\Fulfilment\DeliveryBoardQuery;
use App\Support\Fulfilment\FulfilmentPresenter;
use App\Support\Orders\OrderPresenter;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * One order's delivery side panel (MW-4.1/4.3): the order and its products, every delivery
 * attempt with its driver, text status and failure, the pickup code's state (never the code), the
 * cash and any settlement, and the order timeline with actors. A fixed number of queries.
 */
class ShowDeliveryDetails
{
    use AsAction;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Order $order): array
    {
        Gate::forUser($actor)->authorize('viewOrder', [Delivery::class, $order]);

        $order->load(['customer', 'branch', 'merchant', 'items', 'events.actor', 'deliveries.driver', 'latestDelivery', 'pickupCode', 'cashCollection.driver', 'cashCollection.settlement']);
        $forTayser = $actor->organization_type === OrganizationType::Tayser->value;
        $pickup = $order->pickupCode;

        return [
            ...OrderPresenter::details($order, false, $forTayser),
            'tab' => DeliveryBoardQuery::tabOf($order)?->value,
            'deliveries' => $order->deliveries->sortBy('attempt_no')->values()->map(fn (Delivery $attempt): array => FulfilmentPresenter::delivery($attempt))->all(),
            'pickup_code' => $pickup === null ? null : [
                'issued_at' => $pickup->issued_at->toIso8601String(),
                'used_at' => $pickup->used_at?->toIso8601String(),
                'attempts_left' => $pickup->attemptsLeft(),
                'locked_until' => $pickup->isLocked(now()) ? $pickup->locked_until?->toIso8601String() : null,
            ],
            'cash' => $order->cashCollection === null ? null : FulfilmentPresenter::cash($order->cashCollection),
        ];
    }
}
