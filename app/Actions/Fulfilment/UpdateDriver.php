<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\DriverDetails;
use App\Enums\Governance\AuditEvent;
use App\Models\Driver;
use App\Models\User;
use App\Support\Fulfilment\DriverRegistry;
use Illuminate\Support\Facades\Gate;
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
}
