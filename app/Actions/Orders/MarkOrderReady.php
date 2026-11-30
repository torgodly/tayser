<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderMessage;
use App\Http\Portals\PortalContext;
use App\Models\Order;
use App\Models\User;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\Preparing;
use App\States\Orders\OrderStatus\Ready;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The merchant has checked and packed the order and marks it ready (MW-3.3 «الطلب جاهز؟»): the
 * customer is texted, and the order waits for the handover with the pickup code or a driver
 * (Fulfilment domain).
 */
class MarkOrderReady
{
    use AsAction;

    public function handle(User $actor, Order $order): Order
    {
        Gate::forUser($actor)->authorize('respond', $order);

        return DB::transaction(function () use ($actor, $order): Order {
            $locked = OrderLifecycle::lock($order);
            OrderLifecycle::ensureIn($locked, [Accepted::class, Preparing::class], Ready::class);
            OrderLifecycle::ensureCustomerConfirmed($locked);
            $locked->forceFill(['ready_at' => now()]);
            OrderLifecycle::move($locked, Ready::class, OrderEventType::Ready, $actor);

            NotifyOrderCustomer::run($locked->customer->phone, OrderMessage::Ready, [
                'reference' => (string) $locked->reference,
                'store' => $locked->merchant->displayName(),
                'branch' => $locked->branch->name,
            ]);

            return $locked;
        });
    }

    /**
     * «نعم، الطلب جاهز» (MW-3.3): the panel then shows the order ready for the pickup code.
     */
    public function asController(ActionRequest $request, Order $order): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $this->handle($actor, $order);
        Inertia::flash('order_result', ['kind' => 'ready']);

        return back();
    }
}
