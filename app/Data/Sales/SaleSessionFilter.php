<?php

declare(strict_types=1);

namespace App\Data\Sales;

use App\Data\Orders\OrderListFilter;
use App\Models\Branch;
use Carbon\CarbonImmutable;

/**
 * The in-store sales list's filters (MW-1.2 4103:43817): the branch, a search (sale number, order number or the
 * customer's phone), «الاستلام» (handed over, or confirmed and still to collect) and the period (Tripoli days,
 * today by default), one page at a time.
 */
final readonly class SaleSessionFilter
{
    public const string HANDED_OVER = 'handed_over';

    public const string AWAITING_PICKUP = 'awaiting_pickup';

    public const array PICKUPS = [self::HANDED_OVER, self::AWAITING_PICKUP];

    public const int PER_PAGE = 10;

    public CarbonImmutable $from;

    public CarbonImmutable $to;

    public function __construct(
        public Branch $branch,
        public ?string $search = null,
        public ?string $pickup = null,
        ?CarbonImmutable $from = null,
        ?CarbonImmutable $to = null,
        public int $page = 1,
    ) {
        $today = CarbonImmutable::now(OrderListFilter::TIMEZONE)->startOfDay();
        $this->from = ($from ?? $today)->setTimezone(OrderListFilter::TIMEZONE)->startOfDay();
        $this->to = ($to ?? $from ?? $today)->setTimezone(OrderListFilter::TIMEZONE)->endOfDay();
    }

    /**
     * From the page's query string; unknown values are ignored rather than refused (they come from links).
     *
     * @param  array<string, mixed>  $query
     */
    public static function fromQuery(Branch $branch, array $query): self
    {
        $day = fn (mixed $value): ?CarbonImmutable => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1
            ? CarbonImmutable::createFromFormat('Y-m-d', $value, OrderListFilter::TIMEZONE) ?: null
            : null;
        $search = is_string($query['search'] ?? null) ? mb_substr(trim($query['search']), 0, 40) : '';
        $pickup = $query['pickup'] ?? null;

        return new self(
            $branch,
            $search === '' ? null : $search,
            is_string($pickup) && in_array($pickup, self::PICKUPS, true) ? $pickup : null,
            $day($query['from'] ?? null),
            $day($query['to'] ?? null),
            max(1, (int) (is_numeric($query['page'] ?? null) ? $query['page'] : 1)),
        );
    }
}
