<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Orders\OrderEventType;
use App\Http\Portals\PortalContext;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\AwaitingDriver;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Fulfilment\FulfilmentAudit;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\OrderTimeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Suspends a driver (MW-4.4 «إيقاف سائق»): no new assignments, and orders assigned to them but not
 * yet out go back to «بانتظار سائق» for someone else. An order already out with the driver stays
 * with them until delivered or failed, and cash stays in their custody until handed over.
 * The driver row is suspended first, then each order is released in its own transaction (order
 * row, then attempt), so this never waits on an assignment in the opposite lock order.
 */
class SuspendDriver
{
    use AsAction;

    public function handle(User $actor, Driver $driver): Driver
    {
        Gate::forUser($actor)->authorize('update', $driver);

        $suspended = DB::transaction(function () use ($actor, $driver): Driver {
            $locked = Driver::query()->lockForUpdate()->findOrFail($driver->id);

            if ($locked->isActive()) {
                $locked->forceFill(['status' => DriverStatus::Suspended, 'suspended_at' => now()])->save();
                FulfilmentAudit::driver(AuditEvent::DriverSuspended, $actor, $locked, ['status' => DriverStatus::Active->value], ['status' => DriverStatus::Suspended->value]);
            }

            return $locked;
        });

        $suspended->deliveries()->whereState('status', Assigned::class)->with('order')->get()
            ->each(fn (Delivery $delivery) => $this->release($actor, $delivery));

        return $suspended;
    }

    private function release(User $actor, Delivery $delivery): void
    {
        DB::transaction(function () use ($actor, $delivery): void {
            $order = OrderLifecycle::lock($delivery->order);
            $attempt = Delivery::query()->lockForUpdate()->findOrFail($delivery->id);

            if (! $attempt->status instanceof Assigned || $attempt->driver_id !== $delivery->driver_id) {
                return;
            }

            $attempt->forceFill(['driver_id' => null, 'assigned_at' => null, 'assigned_by_id' => null, 'sms_status' => null, 'sms_sent_at' => null]);
            $attempt->status->transitionTo(AwaitingDriver::class);
            OrderTimeline::record($order, OrderEventType::DriverUnassigned, $actor, ['delivery' => $attempt->public_id]);
        });
    }

    /**
     * «إيقاف السائق» (MW-4.4 «إيقاف سائق · تأكيد»).
     */
    public function asController(ActionRequest $request, Driver $driver): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $suspended = $this->handle($actor, $driver);

        return DeliveryOutcome::flash('driver_suspended', null, ['driver' => ['public_id' => $suspended->public_id, 'short_name' => $suspended->shortName()]]);
    }
}
