<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\OrderEventType;
use App\Http\Portals\PortalContext;
use App\Models\Order;
use App\Models\User;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Preparing;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The merchant starts preparing an accepted order («قيد التجهيز», MW-3.0). Optional: an accepted
 * order may also be marked ready directly. A partly accepted order only while
 * the operations setting `prepare_before_customer_confirms` is on (the state machine's guarded transition).
 */
class StartPreparingOrder
{
    use AsAction;

    public function handle(User $actor, Order $order): Order
    {
        Gate::forUser($actor)->authorize('respond', $order);

        return DB::transaction(function () use ($actor, $order): Order {
            $locked = OrderLifecycle::lock($order);
            OrderLifecycle::ensureIn($locked, [Accepted::class, PartiallyRejected::class], Preparing::class);

            return OrderLifecycle::move($locked, Preparing::class, OrderEventType::Preparing, $actor);
        });
    }

    /**
     * «بدء التجهيز» from the acceptance window: the panel then shows the order in preparation.
     */
    public function asController(ActionRequest $request, Order $order): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $this->handle($actor, $order);
        Inertia::flash('order_result', ['kind' => 'preparing']);

        return back();
    }
}
