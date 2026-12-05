<?php

declare(strict_types=1);

namespace App\Data\Plans;

use App\Enums\Orders\FulfilmentMethod;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\User;
use App\States\Plans\InstallmentStatus\InstallmentStatus;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\Retrying;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The store's installments of a month (MW-6.0): the month, a KPI tab (expected = every installment, collected, second
 * attempt, moved to the end of the plan), the owner's branch, pickup or delivery («الاستلام») and a search by order
 * number or customer name.
 */
final readonly class InstallmentListFilter
{
    public const array TABS = ['expected', 'collected', 'second_attempt', 'moved_to_end'];

    public function __construct(
        public CarbonImmutable $month,
        public ?string $tab = null,
        public ?Branch $branch = null,
        public ?FulfilmentMethod $fulfilment = null,
        public ?string $search = null,
        public int $perPage = 25,
    ) {}

    /**
     * The statuses of the chosen tab; null for every installment of the month.
     *
     * @return list<string>|null
     */
    public function statuses(): ?array
    {
        return match ($this->tab) {
            'collected' => InstallmentStatus::collectedValues(),
            'second_attempt' => [Retrying::$name],
            'moved_to_end' => [MovedToEnd::$name],
            default => null,
        };
    }

    /**
     * The page's URL query: `month` (YYYY-MM, else `$defaultMonth`), `tab`, `search`, `fulfilment` and the owner's
     * `branch` (branch-bound staff see their own; another store's branch is a 404).
     */
    public static function fromRequest(Request $request, User $actor, Merchant $merchant, CarbonImmutable $defaultMonth, int $perPage = 25): self
    {
        $month = $request->query('month');
        $tab = $request->query('tab');
        $branch = $request->query('branch');
        $fulfilment = $request->query('fulfilment');
        $search = $request->query('search');
        $parsed = is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1
            ? CarbonImmutable::createFromFormat('!Y-m', $month, $defaultMonth->timezone)
            : null;

        return new self(
            month: $parsed instanceof CarbonImmutable ? $parsed : $defaultMonth,
            tab: is_string($tab) && in_array($tab, self::TABS, true) ? $tab : null,
            branch: $actor->branch_id === null && is_string($branch) ? $merchant->branches()->where('public_id', $branch)->firstOrFail() : null,
            fulfilment: FulfilmentMethod::tryFrom(is_string($fulfilment) ? $fulfilment : ''),
            search: is_string($search) && trim($search) !== '' ? mb_substr(trim($search), 0, 100) : null,
            perPage: $perPage,
        );
    }
}
