<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\DriverDetails;
use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Governance\AuditEvent;
use App\Models\Driver;
use App\Models\User;
use App\Support\Fulfilment\DriverRegistry;
use Illuminate\Support\Facades\Gate;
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
}
