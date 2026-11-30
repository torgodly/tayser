<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Data\Orders\OrderListFilter;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Models\Merchant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

/**
 * Reads the «الطلبات» filters from the URL (MW-3.0) for the page and its export: `status` (a tab; «جديدة» when
 * absent unless searching, every status for `all`),
 * `search`, `branch` (the owner only; branch-bound staff always see theirs), `from` / `to`
 * (YYYY-MM-DD, Tripoli days), `payment`, `source` and `fulfilment`. Unknown values are ignored. Without a
 * period, «مسلّمة» shows this month and «ملغاة» this week.
 */
final class MerchantOrderFilters
{
    /** The page opens on the new orders, as MW-3.0 draws it; `status=all` lists every order. */
    public const string DEFAULT_TAB = 'new';

    public static function fromRequest(Request $request, User $actor, Merchant $merchant, int $perPage): OrderListFilter
    {
        $status = $request->query('status');
        $branch = $request->query('branch');
        $search = $request->query('search');
        $tab = match (true) {
            $status === null => is_string($search) && trim($search) !== '' ? null : self::DEFAULT_TAB,
            is_string($status) && array_key_exists($status, OrderListFilter::TABS) => $status,
            default => null,
        };
        $from = self::day($request->query('from'));
        $to = self::day($request->query('to'));

        return new OrderListFilter(
            tab: $tab,
            branch: $actor->branch_id === null && is_string($branch) ? $merchant->branches()->where('public_id', $branch)->firstOrFail() : null,
            from: $from,
            to: $to,
            paymentType: PaymentType::tryFrom(self::text($request->query('payment'))),
            source: OrderSource::tryFrom(self::text($request->query('source'))),
            search: is_string($search) ? mb_substr($search, 0, 100) : null,
            perPage: $perPage,
            fulfilment: FulfilmentMethod::tryFrom(self::text($request->query('fulfilment'))),
            settledSince: $from === null && $to === null ? self::recentSince($tab) : null,
        );
    }

    /**
     * Without a chosen period, «مسلّمة» lists this month's deliveries (as its KPI card counts them) and «ملغاة» this
     * week's closed orders (Tripoli calendar, the week from Saturday).
     */
    public static function recentSince(?string $tab): ?CarbonImmutable
    {
        $today = CarbonImmutable::now(OrderListFilter::TIMEZONE);

        return match ($tab) {
            'delivered' => $today->startOfMonth(),
            'closed' => $today->startOfWeek(CarbonInterface::SATURDAY),
            default => null,
        };
    }

    private static function day(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        return CarbonImmutable::createFromFormat('Y-m-d', $value, OrderListFilter::TIMEZONE) ?: null;
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
