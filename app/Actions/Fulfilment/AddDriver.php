<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\DriverDetails;
use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Governance\AuditEvent;
use App\Http\Portals\PortalContext;
use App\Models\Driver;
use App\Models\User;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Fulfilment\DriverRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Adds a driver to the store's registry (MW-4.4 «إضافة سائق»): organisation only, no account
 * and no app; the phone gets order details by SMS. A duplicate phone in the store is refused.
 */
class AddDriver
{
    use AsAction;

    public function handle(User $actor, DriverDetails $details): Driver
    {
        Gate::forUser($actor)->authorize('create', [Driver::class, $details->branch]);

        $driver = new Driver;
        $driver->forceFill(['merchant_id' => $details->branch->merchant_id, 'status' => DriverStatus::Active]);

        return DriverRegistry::save($actor, $driver, $details, AuditEvent::DriverAdded);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.DriverDetails::NAME_MAX],
            'phone' => ['required', 'string', 'max:20'],
            'branch' => ['required', 'string', 'max:40'],
            'vehicle' => ['nullable', 'string', 'max:'.DriverDetails::VEHICLE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return array_map(fn (string $field): string => __("fulfilment.attributes.{$field}"), ['name' => 'name', 'phone' => 'phone', 'branch' => 'branch', 'vehicle' => 'vehicle']);
    }

    /**
     * «حفظ السائق» (MW-4.4 «إضافة سائق»); a phone another driver has refuses with «الرقم مسجّل».
     */
    public function asController(ActionRequest $request): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $driver = $this->handle($actor, DriverDetails::fromRequest($request, $merchant));

        return DeliveryOutcome::flash('driver_added', null, ['driver' => ['public_id' => $driver->public_id, 'short_name' => $driver->shortName()]]);
    }
}
