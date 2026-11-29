<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Data\Orders\OrderListFilter;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Orders\PaymentType;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The home dashboard's sales figures (MW-1.0, Tripoli calendar): installment sales at the store's
 * price per month for the last 12 months (orders whose acceptance stood), the products ordered
 * most this month, and orders placed per day over the last 14 days. Branch-bound staff see their
 * branch; the owner may pick one. Needs the financial view (sellers see no money).
 */
class SummarizeMerchantSales
{
    use AsAction;

    public const int MONTHS = 12;

    public const int DAYS = 14;

    public const int TOP_PRODUCTS = 3;

    /**
     * @return array{months: list<array{month: string, amount: int}>, top_products: list<array{name: string, quantity: int}>, other_quantity: int, daily_orders: list<int>}
     */
    public function handle(User $actor, Merchant $merchant, ?Branch $branch = null): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Order::class, $merchant]);

        if (! $actor->hasPermissionTo(MerchantPermission::OrdersViewFinancials)) {
            throw new AuthorizationException;
        }

        $now = CarbonImmutable::now(OrderListFilter::TIMEZONE);

        return [
            'months' => $this->months($this->orders($actor, $branch), $now),
            ...$this->topProducts($this->orders($actor, $branch), $now),
            'daily_orders' => $this->dailyOrders($this->orders($actor, $branch), $now),
        ];
    }

    /**
     * @return Builder<Order>
     */
    private function orders(User $actor, ?Branch $branch): Builder
    {
        return Order::query()->visibleTo($actor)->when($branch !== null, fn (Builder $scoped) => $scoped->whereBelongsTo($branch));
    }

    /**
     * @param  Builder<Order>  $orders
     * @return list<array{month: string, amount: int}>
     */
    private function months(Builder $orders, CarbonImmutable $now): array
    {
        $first = $now->startOfMonth()->subMonthsNoOverflow(self::MONTHS - 1);
        $totals = [];

        foreach ($this->standing($orders)->where('payment_type', PaymentType::Installment)->where('accepted_at', '>=', $first->utc())
            ->toBase()->select(['accepted_at', 'merchant_total_amount'])->cursor() as $row) {
            $month = CarbonImmutable::parse((string) $row->accepted_at, 'UTC')->setTimezone(OrderListFilter::TIMEZONE)->format('Y-m');
            $totals[$month] = ($totals[$month] ?? 0) + (int) $row->merchant_total_amount;
        }

        return array_map(function (int $offset) use ($first, $totals): array {
            $month = $first->addMonthsNoOverflow($offset)->format('Y-m');

            return ['month' => $month, 'amount' => $totals[$month] ?? 0];
        }, range(0, self::MONTHS - 1));
    }

    /**
     * @param  Builder<Order>  $orders
     * @return array{top_products: list<array{name: string, quantity: int}>, other_quantity: int}
     */
    private function topProducts(Builder $orders, CarbonImmutable $now): array
    {
        $quantities = OrderItem::query()
            ->whereIn('order_id', $this->standing($orders)->where('accepted_at', '>=', $now->startOfMonth()->utc())->select('id'))
            ->toBase()->selectRaw('name, sum(quantity) as quantity')->groupBy('name')->orderByDesc('quantity')->orderBy('name')
            ->pluck('quantity', 'name')->map(fn (mixed $quantity): int => (int) $quantity);

        return [
            'top_products' => array_values($quantities->take(self::TOP_PRODUCTS)->map(fn (int $quantity, string $name): array => ['name' => $name, 'quantity' => $quantity])->all()),
            'other_quantity' => (int) $quantities->skip(self::TOP_PRODUCTS)->sum(),
        ];
    }

    /**
     * @param  Builder<Order>  $orders
     * @return list<int>
     */
    private function dailyOrders(Builder $orders, CarbonImmutable $now): array
    {
        $first = $now->startOfDay()->subDays(self::DAYS - 1);
        $counts = [];

        foreach ($orders->where('created_at', '>=', $first->utc())->toBase()->select(['created_at'])->cursor() as $row) {
            $day = CarbonImmutable::parse((string) $row->created_at, 'UTC')->setTimezone(OrderListFilter::TIMEZONE)->format('Y-m-d');
            $counts[$day] = ($counts[$day] ?? 0) + 1;
        }

        return array_map(fn (int $offset): int => $counts[$first->addDays($offset)->format('Y-m-d')] ?? 0, range(0, self::DAYS - 1));
    }

    /**
     * Orders whose acceptance stands: accepted and not closed since.
     *
     * @param  Builder<Order>  $orders
     * @return Builder<Order>
     */
    private function standing(Builder $orders): Builder
    {
        return (clone $orders)->whereNotNull('accepted_at')->whereNotIn('status', OrderListFilter::TABS['closed']);
    }
}
