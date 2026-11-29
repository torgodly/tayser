<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\DriverStatus;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\Support\Fulfilment\DriverLoad;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «تعيين سائق» modal (MW-4.1): the active drivers of the order's branch with how many orders
 * each has now, least loaded first. Empty means «لا سائقين نشطين»: add one or turn the order into
 * a branch pickup.
 */
class ListAssignableDrivers
{
    use AsAction;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function handle(User $actor, Order $order): array
    {
        Gate::forUser($actor)->authorize('fulfil', [Delivery::class, $order]);

        return DriverLoad::withLoad(Driver::query()->where('branch_id', $order->branch_id)->where('status', DriverStatus::Active))
            ->with('branch')->orderBy('load_count')->orderBy('name')->get()
            ->map(fn (Driver $driver): array => DriverLoad::row($driver))->values()->all();
    }
}
