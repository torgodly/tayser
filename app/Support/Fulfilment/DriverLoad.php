<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Governance\AuditEvent;
use App\Models\Driver;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\WithDriver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\Date;

/**
 * What a driver carries now, as aggregate columns on a drivers query (no N+1): orders assigned or
 * out with them (`load_count`, `out_count`), orders they handed over today, Tripoli time
 * (`delivered_today_count`, MW-4.4 «سلّمت اليوم»), cash collected and not handed over
 * (`cash_in_custody_amount`), differences recorded against them and not settled, kept apart and never netted
 * (`cash_shortfall` owed to the branch, `cash_surplus` handed over in excess; MW4 QA M2), and who suspended them
 * (`suspended_by_name`, from the audit log).
 */
final class DriverLoad
{
    /**
     * @param  Builder<Driver>  $query
     * @return Builder<Driver>
     */
    public static function withLoad(Builder $query): Builder
    {
        $today = Date::now()->setTimezone((string) config('app.display_timezone'))->startOfDay()->utc();

        return $query
            ->withCount([
                'deliveries as load_count' => fn (Builder $attempt) => $attempt->whereIn('status', [Assigned::$name, WithDriver::$name]),
                'deliveries as out_count' => fn (Builder $attempt) => $attempt->where('status', WithDriver::$name),
                'deliveries as delivered_today_count' => fn (Builder $attempt) => $attempt->where('delivered_at', '>=', $today),
            ])
            ->addSelect(['suspended_by_name' => self::suspendedBy()])
            ->withSum(['cashCollections as cash_in_custody_amount' => fn (Builder $cash) => $cash->where('status', CashCollectionStatus::AwaitingCash)], 'expected_amount')
            ->withSum(['cashCollections as cash_shortfall' => fn (Builder $cash) => $cash->where('status', CashCollectionStatus::Discrepancy)->whereDoesntHave('settlement')], 'shortfall_amount')
            ->withSum(['cashCollections as cash_surplus' => fn (Builder $cash) => $cash->where('status', CashCollectionStatus::Discrepancy)->whereDoesntHave('settlement')], 'surplus_amount');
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
            'delivered_today_count' => (int) $driver->getAttribute('delivered_today_count'),
            'suspended_by' => $driver->isActive() ? null : $driver->getAttribute('suspended_by_name'),
            'out_count' => (int) $driver->getAttribute('out_count'),
            'cash_in_custody_amount' => (int) $driver->getAttribute('cash_in_custody_amount'),
            'cash_shortfall' => (int) $driver->getAttribute('cash_shortfall'),
            'cash_surplus' => (int) $driver->getAttribute('cash_surplus'),
        ];
    }

    /**
     * The staff member who last suspended the driver, as the audit log recorded it.
     *
     * @return Builder<User>
     */
    private static function suspendedBy(): Builder
    {
        return User::query()->select('users.name')
            ->join('activity_log', fn (JoinClause $join) => $join->on('activity_log.causer_id', '=', 'users.id')->where('activity_log.causer_type', (new User)->getMorphClass()))
            ->where('activity_log.subject_type', (new Driver)->getMorphClass())
            ->whereColumn('activity_log.subject_id', 'drivers.id')
            ->where('activity_log.event', AuditEvent::DriverSuspended->value)
            ->orderByDesc('activity_log.id')->limit(1);
    }
}
