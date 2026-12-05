<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\FulfilmentMessage;
use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Enums\Orders\OrderEventType;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Delivery;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\WithDriver as DeliveryWithDriver;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\WithDriver;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Fulfilment\FulfilmentPresenter;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The assigned driver leaves the branch with the order (R7.3 «في الطريق»): the attempt and the
 * order are «مع السائق» and the customer is texted to have their code ready (GS6-02).
 */
class SendOrderWithDriver
{
    use AsAction;

    public function handle(User $actor, Delivery $delivery): Delivery
    {
        $delivery->loadMissing('order');
        Gate::forUser($actor)->authorize('fulfil', [Delivery::class, $delivery->order]);

        return DB::transaction(function () use ($actor, $delivery): Delivery {
            $order = OrderLifecycle::lock($delivery->order);
            $attempt = Delivery::query()->lockForUpdate()->findOrFail($delivery->id);

            if (! $attempt->status instanceof Assigned || ! $order->status instanceof Ready) {
                throw new FulfilmentRefusal(FulfilmentRefusalReason::TransitionNotAllowed, ['status' => $attempt->status->label()]);
            }

            $attempt->forceFill(['dispatched_at' => now()]);
            $attempt->status->transitionTo(DeliveryWithDriver::class);
            OrderLifecycle::move($order, WithDriver::class, OrderEventType::HandedToDriver, $actor, ['delivery' => $attempt->public_id]);
            NotifyFulfilmentCustomer::run($order, FulfilmentMessage::WithDriver);

            return $attempt->setRelation('order', $order);
        });
    }

    /**
     * «خرج مع السائق»: the assigned order leaves with its driver; the customer is told it is on the way.
     */
    public function asController(ActionRequest $request, Delivery $delivery): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $attempt = $this->handle($actor, $delivery);

        $driver = $attempt->loadMissing('driver')->driver;

        return DeliveryOutcome::flash('dispatched', $attempt->order, [
            'delivery' => $attempt->public_id,
            'driver' => $driver === null ? null : FulfilmentPresenter::driverRef($driver),
            'sms_status' => $attempt->sms_status?->value,
            'driver_sms_sent' => $attempt->driverSmsSent(),
        ]);
    }
}
