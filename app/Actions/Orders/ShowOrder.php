<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Organizations\OrganizationType;
use App\Models\Order;
use App\Models\User;
use App\Support\Orders\OrderPresenter;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * One order's side panel (MW-3.1, A-5.1): lines at their locked prices, the plan and schedule,
 * the deadline, the timeline with actors, and the net and Tayser's share for those allowed to see
 * money. Loaded in a fixed number of queries.
 */
class ShowOrder
{
    use AsAction;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Order $order): array
    {
        Gate::forUser($actor)->authorize('view', $order);

        $order->load(['customer', 'branch', 'merchant', 'items', 'events.actor']);
        $forTayser = $actor->organization_type === OrganizationType::Tayser->value;

        return OrderPresenter::details($order, Gate::forUser($actor)->allows('viewFinancials', $order), $forTayser);
    }
}
