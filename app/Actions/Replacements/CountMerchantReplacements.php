<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Data\Replacements\ReplacementListFilter;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\Support\Replacements\ReplacementFilters;
use App\Support\Replacements\ReplacementQuery;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «الاستبدال» KPI cards (MW-5.0): new (and the requests whose answer is due within a day), in inspection, and
 * replaced and rejected this month (Tripoli calendar). Branch-bound staff count their branch only.
 */
class CountMerchantReplacements
{
    use AsAction;

    /**
     * @return array{new: int, due_today: int, inspecting: int, replaced: int, rejected: int}
     */
    public function handle(User $actor, Merchant $merchant, ?Branch $branch = null): array
    {
        Gate::forUser($actor)->authorize('viewAny', [ReplacementRequest::class, $merchant]);

        $scoped = fn () => ReplacementRequest::query()->visibleTo($actor)->when($branch !== null, fn ($query) => $query->whereBelongsTo($branch));
        $open = $scoped()->whereIn('status', [...ReplacementListFilter::TABS['new'], ...ReplacementListFilter::TABS['inspecting']])
            ->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $sum = fn (string $tab): int => (int) collect(ReplacementListFilter::TABS[$tab])->sum(fn (string $status): int => (int) ($open[$status] ?? 0));
        $settled = fn (string $tab): int => ReplacementQuery::filtered($scoped(), new ReplacementListFilter(tab: $tab, settledSince: ReplacementFilters::monthStart()))->reorder()->count();

        return [
            'new' => $sum('new'),
            'due_today' => $scoped()->whereIn('status', ['new', 'out_of_window'])->where('respond_by', '<=', now()->addDay())->count(),
            'inspecting' => $sum('inspecting'),
            'replaced' => $settled('replaced'),
            'rejected' => $settled('rejected'),
        ];
    }
}
