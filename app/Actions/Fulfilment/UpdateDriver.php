<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\DriverDetails;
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
 * Edits a driver's name, phone, branch or vehicle (MW-4.4 «تعديل سائق»). Orders already assigned
 * to the driver are not affected. A branch manager may move a driver only within their branch.
 */
class UpdateDriver
{
    use AsAction;

    public function handle(User $actor, Driver $driver, DriverDetails $details): Driver
    {
        Gate::forUser($actor)->authorize('update', $driver);

        if ($details->branch->id !== $driver->branch_id) {
            Gate::forUser($actor)->authorize('create', [Driver::class, $details->branch]);
        }

        return DriverRegistry::save($actor, $driver, $details, AuditEvent::DriverUpdated);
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
     * «حفظ التعديلات» (MW-4.4 «تعديل سائق»): orders already assigned keep their driver.
     */
    public function asController(ActionRequest $request, Driver $driver): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $saved = $this->handle($actor, $driver, DriverDetails::fromRequest($request, $merchant));

        return DeliveryOutcome::flash('driver_updated', null, ['driver' => ['public_id' => $saved->public_id, 'short_name' => $saved->shortName()]]);
    }
}
