<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\DriverBoard;
use App\Data\Fulfilment\DriverListFilter;
use App\Enums\Fulfilment\DriverStatus;
use App\Models\CashCollection;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\WithDriver;
use App\Support\Database\ContainsText;
use App\Support\Fulfilment\DriverLoad;
use App\Support\Phone\LibyanPhone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's driver registry (MW-4.4): KPIs (active, out with orders now, suspended, cash in
 * custody) and a page of drivers with their load and cash, filtered by status, branch and a
 * search by name or phone. A branch manager sees their branch's drivers; Tayser reads any store.
 */
class ListDrivers
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, DriverListFilter $filter = new DriverListFilter): DriverBoard
    {
        Gate::forUser($actor)->authorize('viewAny', [Driver::class, $merchant]);

        $scoped = fn (): Builder => $merchant->drivers()->getQuery()
            ->when($actor->branch_id !== null, fn (Builder $query) => $query->where('branch_id', $actor->branch_id))
            ->when($filter->branch !== null, fn (Builder $query) => $query->whereBelongsTo($filter->branch));
        $search = trim((string) $filter->search);

        $rows = DriverLoad::withLoad($scoped())->with('branch')
            ->when($filter->status !== null, fn (Builder $query) => $query->where('status', $filter->status))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $match) use ($search): void {
                ContainsText::where($match, 'name', $search);
                $match->orWhere('phone', LibyanPhone::parse($search)?->formatE164() ?? '');
            }))
            ->orderBy('status')->orderBy('name')->orderBy('id')
            ->paginate(min(max($filter->perPage, 1), 100))
            ->through(fn (Driver $driver): array => DriverLoad::row($driver));

        return new DriverBoard(
            active: $scoped()->where('status', DriverStatus::Active)->count(),
            withOrders: $scoped()->whereHas('deliveries', fn (Builder $attempt) => $attempt->where('status', WithDriver::$name))->count(),
            suspended: $scoped()->where('status', DriverStatus::Suspended)->count(),
            cashInCustodyAmount: (int) CashCollection::query()->whereIn('driver_id', $scoped()->select('id'))->withDriver()->sum('expected_amount'),
            rows: $rows,
        );
    }
}
