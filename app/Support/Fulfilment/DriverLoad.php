<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Enums\Fulfilment\CashCollectionStatus;
use App\Models\Driver;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\WithDriver;
use Illuminate\Database\Eloquent\Builder;

/**
 * What a driver carries now, as aggregate columns on a drivers query (no N+1): orders assigned or
 * out with them (`load_count`, `out_count`), cash collected and not handed over
 * (`cash_in_custody_amount`), and differences recorded against them and not settled
 * (`unsettled_difference_amount`).
 */
final class DriverLoad
{
    /**
     * @param  Builder<Driver>  $query
     * @return Builder<Driver>
     */
    public static function withLoad(Builder $query): Builder
    {
        return $query
            ->withCount([
                'deliveries as load_count' => fn (Builder $attempt) => $attempt->whereIn('status', [Assigned::$name, WithDriver::$name]),
                'deliveries as out_count' => fn (Builder $attempt) => $attempt->where('status', WithDriver::$name),
            ])
            ->withSum(['cashCollections as cash_in_custody_amount' => fn (Builder $cash) => $cash->where('status', CashCollectionStatus::AwaitingCash)], 'expected_amount')
            ->withSum(['cashCollections as unsettled_difference_amount' => fn (Builder $cash) => $cash->where('status', CashCollectionStatus::Discrepancy)->whereDoesntHave('settlement')], 'difference_amount');
    }

    /**
     * Needs branch and the withLoad() aggregates.
     *
     * @return array<string, mixed>
     */
    public static function row(Driver $driver): array
    {
        return [
            ...FulfilmentPresenter::driver($driver),
            'load_count' => (int) $driver->getAttribute('load_count'),
            'out_count' => (int) $driver->getAttribute('out_count'),
            'cash_in_custody_amount' => (int) $driver->getAttribute('cash_in_custody_amount'),
            'unsettled_difference_amount' => (int) $driver->getAttribute('unsettled_difference_amount'),
        ];
    }
}
