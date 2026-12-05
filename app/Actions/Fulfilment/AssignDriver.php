<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\DeliverySmsStatus;
use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Enums\Orders\OrderEventType;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\AwaitingDriver;
use App\States\Orders\OrderStatus\Ready;
use App\Support\Fulfilment\DeliveryFlow;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Fulfilment\FulfilmentPresenter;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\OrderTimeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Assigns a ready delivery order to an active driver of its branch (MW-4.1 «تعيين سائق»), or
 * reassigns an attempt not yet out. The driver is texted the order once the assignment commits
 * (no driver app), and `sms_status` records whether the text went out; the assignment stands
 * either way. Locks the order, then the attempt, then the driver (checked active under the lock).
 */
class AssignDriver
{
    use AsAction;

    public function handle(User $actor, Order $order, Driver $driver): Delivery
    {
        Gate::forUser($actor)->authorize('fulfil', [Delivery::class, $order]);

        $attempt = DB::transaction(function () use ($actor, $order, $driver): Delivery {
            $locked = OrderLifecycle::lock($order);
            $attempt = DeliveryFlow::currentAttempt($locked);

            if (! $locked->status instanceof Ready || ! ($attempt->status instanceof AwaitingDriver || $attempt->status instanceof Assigned)) {
                throw new FulfilmentRefusal(FulfilmentRefusalReason::TransitionNotAllowed, ['status' => $attempt->status->label()]);
            }

            $assignable = Driver::query()->lockForUpdate()->find($driver->id);

            if ($assignable === null || ! $assignable->isActive() || $assignable->branch_id !== $locked->branch_id) {
                throw new FulfilmentRefusal(FulfilmentRefusalReason::DriverNotAssignable);
            }

            $attempt->forceFill(['driver_id' => $assignable->id, 'assigned_at' => now(), 'assigned_by_id' => $actor->id, 'sms_status' => DeliverySmsStatus::Pending, 'sms_sent_at' => null]);

            if ($attempt->status instanceof AwaitingDriver) {
                $attempt->status->transitionTo(Assigned::class);
            } else {
                $attempt->save();
            }

            OrderTimeline::record($locked, OrderEventType::DriverAssigned, $actor, ['delivery' => $attempt->public_id, 'driver' => $assignable->public_id]);

            return $attempt->setRelation('driver', $assignable);
        });

        return TextDriverAssignment::run($attempt);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['driver' => ['required', 'string', 'max:40']];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['driver' => __('fulfilment.attributes.driver')];
    }

    /**
     * «تعيين سالم وإرسال الرسالة» (MW-4.1): «تم التعيين», or «تعذّر إرسال الرسالة للسائق» when the text did not go out.
     */
    public function asController(ActionRequest $request, Order $order): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $driver = $merchant->drivers()->where('public_id', $request->string('driver')->toString())->firstOrFail();
        $attempt = $this->handle($actor, $order, $driver);

        return DeliveryOutcome::flash('assigned', $order, ['delivery' => $attempt->public_id, 'driver' => FulfilmentPresenter::driverRef($driver), 'sms_status' => $attempt->sms_status?->value, 'driver_sms_sent' => $attempt->driverSmsSent()]);
    }
}
