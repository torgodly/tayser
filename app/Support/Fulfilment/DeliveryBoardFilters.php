<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Data\Fulfilment\DeliveryBoardFilter;
use App\Enums\Fulfilment\DeliveryBoardTab;
use App\Enums\Orders\FulfilmentMethod;
use App\Models\Merchant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The delivery board's URL query (MW-4.0): `tab` (a KPI card; none shows everything to hand over or settle),
 * `search`, the owner's `branch`, `fulfilment` and the `from` / `to` days the orders became ready (Tripoli).
 */
final class DeliveryBoardFilters
{
    public const string TIMEZONE = 'Africa/Tripoli';

    public static function fromRequest(Request $request, User $actor, Merchant $merchant, int $perPage): DeliveryBoardFilter
    {
        $branch = $request->query('branch');
        $search = $request->query('search');

        return new DeliveryBoardFilter(
            tab: DeliveryBoardTab::tryFrom(self::text($request->query('tab'))),
            branch: $actor->branch_id === null && is_string($branch) ? $merchant->branches()->where('public_id', $branch)->firstOrFail() : null,
            search: is_string($search) ? mb_substr($search, 0, 100) : null,
            perPage: $perPage,
            fulfilment: FulfilmentMethod::tryFrom(self::text($request->query('fulfilment'))),
            from: self::day($request->query('from')),
            to: self::day($request->query('to')),
        );
    }

    private static function day(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        return CarbonImmutable::createFromFormat('Y-m-d', $value, self::TIMEZONE)?->startOfDay() ?: null;
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
