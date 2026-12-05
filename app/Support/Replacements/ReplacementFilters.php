<?php

declare(strict_types=1);

namespace App\Support\Replacements;

use App\Data\Replacements\ReplacementListFilter;
use App\Enums\Orders\FulfilmentMethod;
use App\Models\Merchant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Reads the «الاستبدال» filters from the URL (MW-5.0): `status` (a tab; «جديدة» when absent unless searching, every
 * status for `all`), `search`, `branch` (the owner only), `from` / `to` (YYYY-MM-DD, Tripoli days) and `fulfilment`.
 * Unknown values are ignored.
 */
final class ReplacementFilters
{
    public const string DEFAULT_TAB = 'new';

    public static function fromRequest(Request $request, User $actor, Merchant $merchant, int $perPage): ReplacementListFilter
    {
        $status = $request->query('status');
        $branch = $request->query('branch');
        $search = $request->query('search');
        $tab = match (true) {
            $status === null => is_string($search) && trim($search) !== '' ? null : self::DEFAULT_TAB,
            is_string($status) && array_key_exists($status, ReplacementListFilter::TABS) => $status,
            default => null,
        };
        $from = self::day($request->query('from'));
        $to = self::day($request->query('to'));
        $fulfilment = $request->query('fulfilment');

        return new ReplacementListFilter(
            tab: $tab,
            branch: $actor->branch_id === null && is_string($branch) ? $merchant->branches()->where('public_id', $branch)->firstOrFail() : null,
            from: $from,
            to: $to,
            fulfilment: FulfilmentMethod::tryFrom(is_string($fulfilment) ? $fulfilment : ''),
            search: is_string($search) ? mb_substr($search, 0, 100) : null,
            perPage: $perPage,
            settledSince: $from === null && $to === null && in_array($tab, ReplacementListFilter::SETTLED_TABS, true) ? self::monthStart() : null,
        );
    }

    public static function monthStart(): CarbonImmutable
    {
        return CarbonImmutable::now(ReplacementListFilter::TIMEZONE)->startOfMonth();
    }

    private static function day(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        return CarbonImmutable::createFromFormat('Y-m-d', $value, ReplacementListFilter::TIMEZONE) ?: null;
    }
}
