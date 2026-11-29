<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Data\Sales\SaleSessionFilter;
use App\Models\Merchant;
use App\Models\SaleSession;
use App\Models\User;
use App\States\Orders\OrderStatus\Completed;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Sales\SaleSessionStatus\Confirmed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The in-store sales list (MW-1.2 4103:43817), newest first, one page at a time: a branch's sales over the period,
 * narrowed by «الاستلام» and a search by sale number («SS-…»), order number («TS-…») or the customer's phone.
 * Branch-bound staff only reach their branch (the policy answers 404 for another).
 */
class ListSaleSessions
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, SaleSession>
     */
    public function handle(User $actor, Merchant $merchant, SaleSessionFilter $filter): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', [SaleSession::class, $merchant]);
        Gate::forUser($actor)->authorize('create', [SaleSession::class, $filter->branch]);

        return SaleSession::query()->whereBelongsTo($filter->branch)
            ->whereBetween('created_at', [$filter->from->utc(), $filter->to->utc()])
            ->when($filter->pickup !== null, fn (Builder $query) => $this->pickup($query, (string) $filter->pickup))
            ->when($filter->search !== null, fn (Builder $query) => $this->search($query, (string) $filter->search))
            ->with(['customer', 'order'])->latest('id')
            ->paginate(SaleSessionFilter::PER_PAGE, ['*'], 'page', $filter->page);
    }

    /**
     * @param  Builder<SaleSession>  $query
     */
    private function pickup(Builder $query, string $pickup): void
    {
        $handedOver = fn (Builder $order) => $order->whereState('status', [Delivered::class, Completed::class]);

        $pickup === SaleSessionFilter::HANDED_OVER
            ? $query->whereHas('order', $handedOver)
            : $query->whereState('status', Confirmed::class)->whereDoesntHave('order', $handedOver);
    }

    /**
     * @param  Builder<SaleSession>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $term = strtoupper(str_replace(' ', '', $search));
        $digits = ltrim((string) preg_replace('/\D/', '', $search), '0');

        $query->where(function (Builder $match) use ($term, $digits): void {
            if (str_starts_with($term, 'SS-') && strlen($term) > 3) {
                $match->orWhere('public_id', 'like', '%'.substr($term, 3));
            }

            $match->orWhereHas('order', fn (Builder $order) => $order->where('reference', $term));

            if (strlen($digits) >= 3) {
                $match->orWhere('customer_phone', 'like', '%'.$digits.'%');
            }
        });
    }
}
