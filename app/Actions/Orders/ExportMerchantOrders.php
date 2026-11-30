<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Data\Orders\OrderListFilter;
use App\Exports\Orders\MerchantOrdersExport;
use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\Support\Orders\MerchantOrderFilters;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * «تصدير» on «الطلبات» (MW-3.0): the orders the actor may see, with the list's current filters, as an
 * Excel sheet. Branch-bound staff export their branch only.
 */
class ExportMerchantOrders
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, OrderListFilter $filter): MerchantOrdersExport
    {
        Gate::forUser($actor)->authorize('viewAny', [Order::class, $merchant]);

        return new MerchantOrdersExport($actor, new OrderListFilter(
            tab: $filter->tab,
            branch: $filter->branch,
            from: $filter->from,
            to: $filter->to,
            paymentType: $filter->paymentType,
            source: $filter->source,
            search: $filter->search,
            merchant: $merchant,
            fulfilment: $filter->fulfilment,
            settledSince: $filter->settledSince,
        ));
    }

    public function asController(ActionRequest $request): BinaryFileResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $filter = MerchantOrderFilters::fromRequest($request, $actor, $merchant, ShowMerchantOrders::PER_PAGE);

        return Excel::download($this->handle($actor, $merchant, $filter), 'tayser-orders-'.now()->setTimezone(OrderListFilter::TIMEZONE)->format('Y-m-d').'.xlsx');
    }
}
