<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Models\CashCollection;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\User;
use App\Support\Fulfilment\DriverLoad;
use App\Support\Fulfilment\FulfilmentPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A driver's side panel (MW-4.4 «تفاصيل سائق»): their details and load, today's attempts (Tripoli
 * day) with the orders, the cash in their custody, and the differences recorded against them with
 * any settlement. A fixed number of queries.
 */
class ShowDriver
{
    use AsAction;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Driver $driver): array
    {
        Gate::forUser($actor)->authorize('view', $driver);

        $loaded = DriverLoad::withLoad(Driver::query()->whereKey($driver->id))->with('branch')->firstOrFail();
        $today = Date::now()->setTimezone((string) config('app.display_timezone'))->startOfDay()->utc();

        $attempts = $loaded->deliveries()->with(['order.customer', 'order.items', 'driver'])
            ->where(fn (Builder $recent) => $recent->where('assigned_at', '>=', $today)->orWhere('updated_at', '>=', $today))
            ->latest('id')->get();
        $cash = $loaded->cashCollections()->with(['order', 'driver', 'settlement'])
            ->where(fn (Builder $open) => $open->withDriver()->orWhere(fn (Builder $differences) => $differences->unsettledDiscrepancy()))
            ->latest('id')->get();

        return [
            ...DriverLoad::row($loaded),
            'today' => $attempts->map(fn (Delivery $attempt): array => [
                ...FulfilmentPresenter::delivery($attempt),
                'order' => ['public_id' => $attempt->order->public_id, 'reference' => $attempt->order->reference, 'customer' => $attempt->order->customer->shopperDisplayName(), 'item' => $attempt->order->items->first()?->name],
            ])->all(),
            'cash' => $cash->map(fn (CashCollection $collection): array => [
                ...FulfilmentPresenter::cash($collection),
                'order' => ['public_id' => $collection->order->public_id, 'reference' => $collection->order->reference],
            ])->all(),
        ];
    }
}
