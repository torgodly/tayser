<?php

declare(strict_types=1);

namespace App\Support\Dashboard;

use App\Data\Orders\OrderListFilter;
use App\Enums\Orders\PaymentType;
use App\Models\Branch;
use App\Models\Installment;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The series behind the home KPI sparklines (MW-1.0 4103:40208), Tripoli calendar: per day over the last DAYS days,
 * installment sales at the store's price, orders received and orders made ready; per month over the last 12 months,
 * the store's installments due. Each card's line is its own metric over time, so its shape means something.
 */
final class HomeTrends
{
    public const int DAYS = 30;

    public const int MONTHS = 12;

    /**
     * Orders received and made ready per day (no money: every role that sees the cards).
     *
     * @return array{new: list<int>, ready: list<int>}
     */
    public static function orders(User $user, ?Branch $branch): array
    {
        return [
            'new' => self::daily(self::scoped($user, $branch), 'created_at', null),
            'ready' => self::daily(self::scoped($user, $branch)->whereNotNull('ready_at'), 'ready_at', null),
        ];
    }

    /**
     * Installment sales at the store's price per day, by the day the sale was accepted (orders whose acceptance stood).
     *
     * @return list<int>
     */
    public static function sales(User $user, ?Branch $branch): array
    {
        $standing = self::scoped($user, $branch)->where('payment_type', PaymentType::Installment)->whereNotNull('accepted_at')
            ->whereNotIn('status', OrderListFilter::TABS['closed']);

        return self::daily($standing, 'accepted_at', 'merchant_total_amount');
    }

    /**
     * The store's installments due per month over the last 12 months, the current month last.
     *
     * @return list<int>
     */
    public static function installments(User $user, ?Branch $branch): array
    {
        $first = CarbonImmutable::now(OrderListFilter::TIMEZONE)->startOfMonth()->subMonthsNoOverflow(self::MONTHS - 1);
        $totals = Installment::query()
            ->whereHas('plan', fn (Builder $plan) => $plan->whereIn('order_id', self::scoped($user, $branch)->select('id')))
            ->where('due_month', '>=', $first->toDateString())
            ->toBase()->select(['due_month', 'amount'])->get()
            ->groupBy(fn (object $row): string => substr((string) $row->due_month, 0, 7))
            ->map(fn ($rows): int => (int) $rows->sum('amount'));

        return array_map(fn (int $offset): int => (int) ($totals[$first->addMonthsNoOverflow($offset)->format('Y-m')] ?? 0), range(0, self::MONTHS - 1));
    }

    /**
     * @return Builder<Order>
     */
    private static function scoped(User $user, ?Branch $branch): Builder
    {
        return Order::query()->visibleTo($user)->when($branch !== null, fn (Builder $scoped) => $scoped->whereBelongsTo($branch));
    }

    /**
     * A count (or the sum of a column) per Tripoli day over the last DAYS days, today last.
     *
     * @param  Builder<Order>  $orders
     * @return list<int>
     */
    private static function daily(Builder $orders, string $column, ?string $sum): array
    {
        $first = CarbonImmutable::now(OrderListFilter::TIMEZONE)->startOfDay()->subDays(self::DAYS - 1);
        $totals = [];

        foreach ($orders->where($column, '>=', $first->utc())->toBase()->select(array_values(array_filter([$column, $sum])))->cursor() as $row) {
            $day = CarbonImmutable::parse((string) $row->{$column}, 'UTC')->setTimezone(OrderListFilter::TIMEZONE)->format('Y-m-d');
            $totals[$day] = ($totals[$day] ?? 0) + ($sum === null ? 1 : (int) $row->{$sum});
        }

        return array_map(fn (int $offset): int => $totals[$first->addDays($offset)->format('Y-m-d')] ?? 0, range(0, self::DAYS - 1));
    }
}
