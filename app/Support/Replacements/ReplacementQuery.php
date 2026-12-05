<?php

declare(strict_types=1);

namespace App\Support\Replacements;

use App\Data\Replacements\ReplacementListFilter;
use App\Models\ReplacementRequest;
use App\Support\Database\ContainsText;
use Illuminate\Database\Eloquent\Builder;

/**
 * Applies the «الاستبدال» filters to a requests query; the requests waiting for the store's answer first, by deadline,
 * then the newest (MW-5.0).
 */
final class ReplacementQuery
{
    /**
     * @param  Builder<ReplacementRequest>  $query
     * @return Builder<ReplacementRequest>
     */
    public static function filtered(Builder $query, ReplacementListFilter $filter): Builder
    {
        $statuses = $filter->statuses();
        $search = trim((string) $filter->search);

        return $query
            ->when($statuses !== null, fn (Builder $scoped) => $scoped->whereIn('status', $statuses ?? []))
            ->when($filter->branch !== null, fn (Builder $scoped) => $scoped->whereBelongsTo($filter->branch))
            ->when($filter->fulfilment !== null, fn (Builder $scoped) => $scoped->whereHas('order', fn (Builder $order) => $order->where('fulfilment', $filter->fulfilment)))
            ->when($filter->settledSince !== null, fn (Builder $scoped) => $scoped->where(fn (Builder $settled) => $settled
                ->where('closed_at', '>=', $filter->settledSince?->utc())->orWhere('status', 'disputed')))
            ->when($filter->from !== null, fn (Builder $scoped) => $scoped->where('created_at', '>=', $filter->from?->shiftTimezone(ReplacementListFilter::TIMEZONE)->startOfDay()->utc()))
            ->when($filter->to !== null, fn (Builder $scoped) => $scoped->where('created_at', '<=', $filter->to?->shiftTimezone(ReplacementListFilter::TIMEZONE)->endOfDay()->utc()))
            ->when($search !== '', fn (Builder $scoped) => $scoped->where(function (Builder $match) use ($search): void {
                ContainsText::where($match, 'reference', $search);
                $match->orWhereHas('order', fn (Builder $order) => ContainsText::where($order, 'reference', $search))
                    ->orWhereHas('customer', fn (Builder $customer) => ContainsText::where($customer, 'name', $search));
            }))
            ->orderByRaw("case when status in ('new', 'out_of_window') then 0 else 1 end")
            ->orderByRaw("case when status in ('new', 'out_of_window') then respond_by end asc")
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
