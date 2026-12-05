<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\DeliveryBoard;
use App\Data\Fulfilment\DeliveryBoardFilter;
use App\Enums\Fulfilment\DeliveryBoardTab;
use App\Models\CashCollection;
use App\Models\Delivery;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\Support\Fulfilment\DeliveryBoardQuery;
use App\Support\Fulfilment\FulfilmentPresenter;
use App\Support\Orders\OrderPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's delivery board (MW-4.0): KPI counts that double as filters (at the branch, waiting
 * for a driver, assigned, with drivers, failed, cash with drivers), the attempts failed today and
 * the cash still with drivers, then a page of orders, newest ready first. Branch-bound staff see
 * their branch; Tayser reads any store. A fixed number of queries whatever the page size.
 */
class ShowDeliveryBoard
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, DeliveryBoardFilter $filter = new DeliveryBoardFilter): DeliveryBoard
    {
        Gate::forUser($actor)->authorize('viewBoard', [Delivery::class, $merchant]);

        $scoped = fn (): Builder => DeliveryBoardQuery::scoped($actor, $merchant)
            ->when($filter->branch !== null, fn (Builder $query) => $query->whereBelongsTo($filter->branch));
        $counts = [];

        foreach (DeliveryBoardTab::cases() as $tab) {
            $counts[$tab->value] = DeliveryBoardQuery::onTab($scoped(), $tab)->count();
        }

        $rows = DeliveryBoardQuery::onTab($scoped(), $filter->tab)
            ->when(trim((string) $filter->search) !== '', fn (Builder $query) => DeliveryBoardQuery::search($query, trim((string) $filter->search)))
            ->when($filter->fulfilment !== null, fn (Builder $query) => $query->where('fulfilment', $filter->fulfilment))
            ->when($filter->from !== null, fn (Builder $query) => $query->where('ready_at', '>=', $filter->from?->startOfDay()->utc()))
            ->when($filter->to !== null, fn (Builder $query) => $query->where('ready_at', '<', $filter->to?->addDay()->startOfDay()->utc()))
            ->with(['customer', 'branch', 'items', 'latestDelivery.driver', 'cashCollection'])
            ->orderByDesc('ready_at')->orderByDesc('id')
            ->paginate(min(max($filter->perPage, 1), 100))
            ->through(fn (Order $order): array => self::row($order));

        return new DeliveryBoard($counts, self::failedToday($scoped()), self::cashWithDrivers($scoped()), $rows);
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(Order $order): array
    {
        return [
            ...OrderPresenter::row($order),
            'tab' => DeliveryBoardQuery::tabOf($order)?->value,
            'fulfilment' => $order->fulfilment->value,
            'delivery_address' => $order->delivery_address,
            'items' => $order->items->pluck('name')->values()->all(),
            'ready_at' => $order->ready_at?->toIso8601String(),
            'delivery' => $order->latestDelivery === null ? null : FulfilmentPresenter::delivery($order->latestDelivery),
            'cash' => $order->cashCollection === null ? null : [
                'public_id' => $order->cashCollection->public_id,
                'status' => $order->cashCollection->status->value,
                'expected_amount' => $order->cashCollection->expected_amount,
                'collected_at' => $order->cashCollection->collected_at->toIso8601String(),
            ],
        ];
    }

    /**
     * @param  Builder<Order>  $orders
     */
    private static function failedToday(Builder $orders): int
    {
        $today = Date::now()->setTimezone((string) config('app.display_timezone'))->startOfDay()->utc();

        return Delivery::query()->whereIn('order_id', $orders->select('id'))->where('failed_at', '>=', $today)->count();
    }

    /**
     * @param  Builder<Order>  $orders
     */
    private static function cashWithDrivers(Builder $orders): int
    {
        return (int) CashCollection::query()->whereIn('order_id', $orders->select('id'))->withDriver()->sum('expected_amount');
    }
}
