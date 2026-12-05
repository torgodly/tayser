<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\DriverListFilter;
use App\Exports\Fulfilment\DriversExport;
use App\Http\Portals\PortalContext;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Fulfilment\DeliveryBoardFilters;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * «تصدير» on the driver registry (MW-4.4): the drivers with their load and cash as an Excel sheet.
 */
class ExportDrivers
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, DriverListFilter $filter): DriversExport
    {
        Gate::forUser($actor)->authorize('viewAny', [Driver::class, $merchant]);

        return new DriversExport($actor, $merchant, $filter);
    }

    public function asController(ActionRequest $request): BinaryFileResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $filter = DriverListFilter::fromRequest($request, $actor, $merchant);

        return Excel::download($this->handle($actor, $merchant, $filter), 'tayser-drivers-'.now()->setTimezone(DeliveryBoardFilters::TIMEZONE)->format('Y-m-d').'.xlsx');
    }
}
