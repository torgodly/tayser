<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\DeliveryBoardFilter;
use App\Exports\Fulfilment\DeliveryBoardExport;
use App\Http\Portals\PortalContext;
use App\Models\Delivery;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Fulfilment\DeliveryBoardFilters;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * «تصدير» on the delivery board (MW-4.0): the board with its filters as an Excel sheet.
 */
class ExportDeliveryBoard
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, DeliveryBoardFilter $filter): DeliveryBoardExport
    {
        Gate::forUser($actor)->authorize('viewBoard', [Delivery::class, $merchant]);

        return new DeliveryBoardExport($actor, $merchant, $filter);
    }

    public function asController(ActionRequest $request): BinaryFileResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $filter = DeliveryBoardFilters::fromRequest($request, $actor, $merchant, ShowMerchantDelivery::PER_PAGE);

        return Excel::download($this->handle($actor, $merchant, $filter), 'tayser-delivery-'.now()->setTimezone(DeliveryBoardFilters::TIMEZONE)->format('Y-m-d').'.xlsx');
    }
}
