<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Data\Sales\SaleSessionFilter;
use App\Enums\Sales\SaleSessionOutcome;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\LimitIncreaseRequest;
use App\Models\Merchant;
use App\Models\ProductVariant;
use App\Models\SaleSession;
use App\Models\User;
use App\States\Sales\SaleSessionStatus\Cart;
use App\Support\Sales\SaleCounts;
use App\Support\Sales\SaleLinking;
use App\Support\Sales\SalePresenter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «بيع جديد» page (MW-1.2): today's in-store sales with their KPIs, and the open sale (`?session=`) in its panel:
 * the cart, linking the customer (QR code or phone) and every outcome after it. The cart search (`?q=`) loads only
 * when asked. The seller sells at their branch; the owner picks one (`?branch=`, the first branch by default).
 */
class ShowInStoreSales
{
    use AsAction;

    public const string LINK_CODES = 'sales.link_codes';

    public const string CHECKS = 'sales.checks';

    /**
     * @return array{branch: array{public_id: string, name: string}, branches: list<array{public_id: string, name: string}>, counts: array<string, int>, sessions: array{data: list<array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int}}}
     */
    public function handle(User $seller, Merchant $merchant, SaleSessionFilter $filter): array
    {
        $branch = $filter->branch;
        Gate::forUser($seller)->authorize('create', [SaleSession::class, $branch]);
        $today = ListTodaySaleSessions::run($seller, $merchant);
        $page = ListSaleSessions::run($seller, $merchant, $filter);
        $sessions = $page->getCollection();
        $variants = $this->variants($sessions);
        $counts = $today['sessions']->filter(fn (SaleSession $session): bool => $session->branch_id === $branch->id);

        return [
            'branch' => ['public_id' => $branch->public_id, 'name' => $branch->name],
            'branches' => $seller->branch_id === null
                ? array_values($merchant->branches()->orderBy('id')->get(['public_id', 'name'])->map(fn (Branch $each): array => ['public_id' => $each->public_id, 'name' => $each->name])->all())
                : [],
            'counts' => SaleCounts::of($counts),
            'sessions' => [
                'data' => array_values($sessions->map(fn (SaleSession $session): array => SalePresenter::row($session, $variants))->all()),
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
            ],
        ];
    }

    public function asController(ActionRequest $request): Response
    {
        [$seller, $merchant] = PortalContext::merchantStaff($request);
        $seller->loadMissing('branch');
        $branch = $seller->branch ?? $merchant->branches()->when(
            is_string($request->query('branch')),
            fn ($scoped) => $scoped->where('public_id', $request->query('branch')),
        )->orderBy('id')->firstOrFail();
        $sessionId = $request->query('session');

        return Inertia::render('merchant/sales', [
            ...$this->handle($seller, $merchant, SaleSessionFilter::fromQuery($branch, $request->query())),
            'filters' => array_filter($request->only(['search', 'pickup', 'from', 'to', 'branch', 'page']), is_string(...)),
            'current' => is_string($sessionId) ? $this->current($request, $seller, $sessionId) : null,
            'catalog' => Inertia::optional(fn (): array => SearchSellableVariants::run($seller, $branch, (string) $request->query('q', ''))),
        ]);
    }

    /**
     * The open sale's panel; another store's or branch's sale answers 404.
     *
     * @return array<string, mixed>
     */
    private function current(ActionRequest $request, User $seller, string $publicId): array
    {
        $session = SaleSession::query()->with(['customer', 'order'])->where('public_id', $publicId)->firstOrFail();
        Gate::forUser($seller)->authorize('manage', $session);
        $stored = $request->session()->get(self::LINK_CODES.'.'.$publicId);
        $linkCode = is_array($stored) && is_string($stored['code'] ?? null) && is_string($stored['expires_at'] ?? null)
            && now()->lt($stored['expires_at']) && $session->status instanceof Cart && $session->outcome === null
            ? ['code' => $stored['code'], 'expires_at' => $stored['expires_at']]
            : null;
        $check = $request->session()->get(self::CHECKS.'.'.$publicId);

        return SalePresenter::details($session, $this->variants(collect([$session])), $linkCode, $this->overLimit($seller, $session) ?? (is_array($check) ? $check : null));
    }

    /**
     * An open cart over its customer's limit is checked again on every visit (MW-1.2 4113:19198): the monthly
     * difference stays shown after a reload or for a sale linked elsewhere, and «اطلب رفع حد للزبون» follows the
     * store's requests (none open, none refused lately) and the seller's right to make one.
     *
     * @return array<string, mixed>|null
     */
    private function overLimit(User $seller, SaleSession $session): ?array
    {
        if ($session->outcome !== SaleSessionOutcome::OverLimit || $session->customer === null || ! $session->status instanceof Cart) {
            return null;
        }

        $figures = app(SaleLinking::class)->check($session, $session->customer)->figures();
        $figures['can_request_limit_increase'] = $figures['can_request_limit_increase'] && Gate::forUser($seller)->allows('create', LimitIncreaseRequest::class);

        return $figures;
    }

    /**
     * @param  Collection<int, SaleSession>  $sessions
     * @return Collection<int, ProductVariant>
     */
    private function variants(Collection $sessions): Collection
    {
        $ids = $sessions->flatMap(fn (SaleSession $session): array => array_column($session->cart, 'variant_id'))->unique()->values()->all();

        return ProductVariant::query()->with(['product.category', 'product.media'])->findMany($ids)->keyBy('id');
    }
}
