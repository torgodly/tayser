<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Data\Orders\OrderListFilter;
use App\Models\Order;
use App\Models\User;
use App\Support\Orders\OrderQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser's monitoring list of every order in every store (A-5.0): filtered by status tab, store,
 * branch, date, way of paying, source and search. Monitoring only; the store and the bank decide.
 */
class ListPlatformOrders
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function handle(User $actor, OrderListFilter $filter = new OrderListFilter): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('monitor', Order::class);

        $query = Order::query()->with(['customer', 'branch', 'merchant'])->withCount('items');

        return OrderQuery::filtered($query, $filter)->paginate(min(max($filter->perPage, 1), 100));
    }
}
