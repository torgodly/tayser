<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Delivery;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\WithDriver;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Fulfilment\FulfilmentPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Sends the order to the assigned driver again (MW-4.1 «تعذّر إرسال الرسالة للسائق» → resend),
 * while the attempt is assigned or out with the driver.
 */
class ResendDriverText
{
    use AsAction;

    public function handle(User $actor, Delivery $delivery): Delivery
    {
        $delivery->loadMissing(['order.customer', 'order.merchant', 'order.branch', 'order.items', 'driver']);
        Gate::forUser($actor)->authorize('fulfil', [Delivery::class, $delivery->order]);

        if (! $delivery->status instanceof Assigned && ! $delivery->status instanceof WithDriver) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::TransitionNotAllowed, ['status' => $delivery->status->label()]);
        }

        return TextDriverAssignment::run($delivery);
    }

    /**
     * «إعادة إرسال الرسالة» (MW-4.1 «تعذّر إرسال الرسالة للسائق»).
     */
    public function asController(ActionRequest $request, Delivery $delivery): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $attempt = $this->handle($actor, $delivery);
        $driver = $attempt->driver;

        return DeliveryOutcome::flash('assigned', $attempt->order, [
            'delivery' => $attempt->public_id,
            'driver' => $driver === null ? null : FulfilmentPresenter::driverRef($driver),
            'sms_status' => $attempt->sms_status?->value,
            'driver_sms_sent' => $attempt->driverSmsSent(),
        ]);
    }
}
