<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Data\Replacements\ReplacementListFilter;
use App\Enums\Identity\Permissions\MerchantPermission as Can;
use App\Enums\Organizations\BranchStatus;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\Support\Replacements\ReplacementFilters;
use App\Support\Replacements\ReplacementPresenter;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «الاستبدال» page (MW-5.0): the KPI tabs (deferred), search, the branch (owner), pickup or delivery and period
 * filters, and the paginated table, requests waiting for an answer first by deadline. `?request=` opens a request's
 * side panel (MW-5.1) with its decisions (MW-5.2 – MW-5.4). Owners and branch managers only (sellers 403).
 */
class ShowMerchantReplacements
{
    use AsAction;

    public const int PER_PAGE = 10;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Merchant $merchant, ReplacementListFilter $filter): array
    {
        $page = ListMerchantReplacements::run($actor, $merchant, $filter);

        return [
            'filters' => [
                'status' => $filter->tab,
                'search' => $filter->search,
                'branch' => $filter->branch?->public_id,
                'from' => $filter->from?->toDateString(),
                'to' => $filter->to?->toDateString(),
                'fulfilment' => $filter->fulfilment?->value,
                'recent' => $filter->settledSince === null ? null : 'month',
            ],
            'branch' => $actor->branch === null ? null : ['public_id' => $actor->branch->public_id, 'name' => $actor->branch->name],
            'branches' => $merchant->branches()->where('status', BranchStatus::Active)->orderBy('id')->get()
                ->map(fn (Branch $branch): array => ['public_id' => $branch->public_id, 'name' => $branch->name])->values()->all(),
            'requests' => [
                'data' => array_values($page->getCollection()->map(fn (ReplacementRequest $request): array => ReplacementPresenter::row($request))->all()),
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
            ],
        ];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(Can::ReplacementsManage);
    }

    public function asController(ActionRequest $request): Response
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $actor->loadMissing('branch');
        $filter = ReplacementFilters::fromRequest($request, $actor, $merchant, self::PER_PAGE);

        return Inertia::render('merchant/exchanges', [
            ...$this->handle($actor, $merchant, $filter),
            'counts' => Inertia::defer(fn (): array => [
                ...CountMerchantReplacements::run($actor, $merchant, $actor->branch === null ? $filter->branch : null),
                'refreshed_at' => now()->toIso8601String(),
            ]),
            'request' => fn (): ?array => $this->panel($request, $actor, $merchant),
        ]);
    }

    /**
     * The side panel of `?request=`.
     *
     * @return array<string, mixed>|null
     */
    private function panel(ActionRequest $request, User $actor, Merchant $merchant): ?array
    {
        $publicId = $request->query('request');

        if (! is_string($publicId)) {
            return null;
        }

        $replacement = ReplacementRequest::query()->whereBelongsTo($merchant)->where('public_id', $publicId)->firstOrFail();
        Gate::forUser($actor)->authorize('view', $replacement);
        $replacement->load(['merchant', 'customer', 'branch', 'order', 'item', 'replacementBranch', 'media', 'variant.product.media', 'variant.product.category']);

        return ReplacementPresenter::panel($replacement);
    }
}
