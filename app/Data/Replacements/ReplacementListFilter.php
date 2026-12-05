<?php

declare(strict_types=1);

namespace App\Data\Replacements;

use App\Enums\Orders\FulfilmentMethod;
use App\Models\Branch;
use Carbon\CarbonImmutable;

/**
 * Filters of the «الاستبدال» list (MW-5.0): a tab, the branch, a period (Tripoli days, by request date), how the order
 * was received («الاستلام»: pickup or delivery) and a search by request or order reference or customer name. Without
 * a period «تم الاستبدال» and «مرفوضة» show this month (`settledSince`, as their KPI cards say «هذا الشهر»).
 */
final readonly class ReplacementListFilter
{
    public const string TIMEZONE = 'Africa/Tripoli';

    /**
     * «جديدة» holds what waits for the store's answer and what went to Tayser for lack of one; «قيد الفحص» what was
     * accepted and is not settled; «مرفوضة» rejections, disputed ones included.
     *
     * @var array<string, list<string>>
     */
    public const array TABS = [
        'new' => ['new', 'out_of_window', 'escalated'],
        'inspecting' => ['accepted_for_inspection', 'inspecting', 'replacement_ready', 'no_replacement'],
        'replaced' => ['replaced'],
        'rejected' => ['rejected', 'disputed'],
    ];

    /** Tabs that count this month's settled requests when no period is chosen. */
    public const array SETTLED_TABS = ['replaced', 'rejected'];

    public function __construct(
        public ?string $tab = null,
        public ?Branch $branch = null,
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
        public ?FulfilmentMethod $fulfilment = null,
        public ?string $search = null,
        public int $perPage = 10,
        public ?CarbonImmutable $settledSince = null,
    ) {}

    /**
     * @return list<string>|null
     */
    public function statuses(): ?array
    {
        return $this->tab === null ? null : (self::TABS[$this->tab] ?? []);
    }
}
