<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Data\Orders\OrderListFilter;
use App\Models\Order;
use App\Support\Database\ContainsText;
use Illuminate\Database\Eloquent\Builder;

/**
 * Applies the list filters to an orders query; newest first, with new orders on top ordered by
 * their deadline (MW-3.0 «الجديدة أولاً مع المهلة»).
 */
final class OrderQuery
{
    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public static function filtered(Builder $query, OrderListFilter $filter): Builder
    {
        $statuses = $filter->statuses();
        $search = $filter->search === null ? '' : trim($filter->search);

        return $query
            ->when($statuses !== null, fn (Builder $scoped) => $scoped->whereIn('status', $statuses ?? []))
            ->when($filter->merchant !== null, fn (Builder $scoped) => $scoped->whereBelongsTo($filter->merchant))
            ->when($filter->branch !== null, fn (Builder $scoped) => $scoped->whereBelongsTo($filter->branch))
            ->when($filter->paymentType !== null, fn (Builder $scoped) => $scoped->where('payment_type', $filter->paymentType))
            ->when($filter->source !== null, fn (Builder $scoped) => $scoped->where('source', $filter->source))
            ->when($filter->fulfilment !== null, fn (Builder $scoped) => $scoped->where('fulfilment', $filter->fulfilment))
            ->when($filter->settledSince !== null && $filter->tab === 'delivered', fn (Builder $scoped) => $scoped->where('delivered_at', '>=', $filter->settledSince?->utc()))
            ->when($filter->settledSince !== null && $filter->tab === 'closed', fn (Builder $scoped) => $scoped->where('closed_at', '>=', $filter->settledSince?->utc()))
            ->when($filter->from !== null, fn (Builder $scoped) => $scoped->where('created_at', '>=', $filter->from?->shiftTimezone(OrderListFilter::TIMEZONE)->startOfDay()->utc()))
            ->when($filter->to !== null, fn (Builder $scoped) => $scoped->where('created_at', '<=', $filter->to?->shiftTimezone(OrderListFilter::TIMEZONE)->endOfDay()->utc()))
            ->when($search !== '', fn (Builder $scoped) => $scoped->where(function (Builder $match) use ($search): void {
                ContainsText::where($match, 'reference', $search);
                $match->orWhereHas('customer', fn (Builder $customer) => ContainsText::where($customer, 'name', $search));
            }))
            ->orderByRaw("case when status = 'new' then 0 else 1 end")
            ->orderByRaw("case when status = 'new' then respond_by end asc")
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
