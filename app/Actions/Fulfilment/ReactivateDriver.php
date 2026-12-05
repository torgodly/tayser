<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Governance\AuditEvent;
use App\Http\Portals\PortalContext;
use App\Models\Driver;
use App\Models\User;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Fulfilment\FulfilmentAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Makes a suspended driver assignable again (MW-4.4). Calling it on an active driver changes
 * nothing.
 */
class ReactivateDriver
{
    use AsAction;

    public function handle(User $actor, Driver $driver): Driver
    {
        Gate::forUser($actor)->authorize('update', $driver);

        return DB::transaction(function () use ($actor, $driver): Driver {
            $locked = Driver::query()->lockForUpdate()->findOrFail($driver->id);

            if (! $locked->isActive()) {
                $locked->forceFill(['status' => DriverStatus::Active, 'suspended_at' => null])->save();
                FulfilmentAudit::driver(AuditEvent::DriverReactivated, $actor, $locked, ['status' => DriverStatus::Suspended->value], ['status' => DriverStatus::Active->value]);
            }

            return $locked;
        });
    }

    /**
     * «إعادة تفعيل» of a suspended driver (MW-4.4): assignable again.
     */
    public function asController(ActionRequest $request, Driver $driver): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $active = $this->handle($actor, $driver);

        return DeliveryOutcome::flash('driver_reactivated', null, ['driver' => ['public_id' => $active->public_id, 'short_name' => $active->shortName()]]);
    }
}
