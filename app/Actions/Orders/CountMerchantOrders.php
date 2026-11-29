<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Data\Orders\OrderListFilter;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The orders KPI cards (MW-3.0, MW-1.0) in one grouped query: needs action (new or on hold), new,
 * in preparation, ready, and delivered this month (Tripoli calendar). Branch-bound staff count
 * their branch only; the owner may pick a branch or all.
 */
class CountMerchantOrders
{
    use AsAction;

    /**
     * @return array{needs_action: int, new: int, preparing: int, ready: int, delivered_this_month: int}
     */
    public function handle(User $actor, Merchant $merchant, ?Branch $branch = null): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Order::class, $merchant]);

        $counts = Order::query()->visibleTo($actor)
            ->when($branch !== null, fn ($scoped) => $scoped->whereBelongsTo($branch))
            ->whereIn('status', [...OrderListFilter::TABS['needs_action'], ...OrderListFilter::TABS['preparing'], ...OrderListFilter::TABS['ready']])
            ->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $sum = fn (string $tab): int => (int) collect(OrderListFilter::TABS[$tab])->sum(fn (string $status): int => (int) ($counts[$status] ?? 0));
        $monthStart = now()->setTimezone(OrderListFilter::TIMEZONE)->startOfMonth()->utc();

        return [
            'needs_action' => $sum('needs_action'),
            'new' => $sum('new'),
            'preparing' => $sum('preparing'),
            'ready' => $sum('ready'),
            'delivered_this_month' => Order::query()->visibleTo($actor)
                ->when($branch !== null, fn ($scoped) => $scoped->whereBelongsTo($branch))
                ->whereIn('status', OrderListFilter::TABS['delivered'])->where('delivered_at', '>=', $monthStart)->count(),
        ];
    }
}
