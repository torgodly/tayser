<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Data\Orders\OrderListFilter;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\Support\Orders\OrderQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's orders (MW-3.0), filtered by status tab, branch, date, way of paying, source, pickup
 * or delivery and a
 * search by reference or customer name; new orders first by deadline. Branch-bound staff see only
 * their branch, and each store only its own part of a multi-store checkout (GS3-03).
 */
class ListMerchantOrders
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function handle(User $actor, Merchant $merchant, OrderListFilter $filter = new OrderListFilter): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', [Order::class, $merchant]);

        $query = Order::query()->visibleTo($actor)->with(['customer', 'branch'])->withCount('items');

        return OrderQuery::filtered($query, new OrderListFilter(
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
        ))->paginate(min(max($filter->perPage, 1), 100));
    }
}
