<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Data\Orders\OrderListFilter;
use App\Enums\Identity\Permissions\MerchantPermission as Can;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Organizations\BranchStatus;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\Transitions\PrepareBeforeCustomerConfirms;
use App\Support\Orders\MerchantOrderFilters;
use App\Support\Orders\MerchantOrderPresenter;
use App\Support\Orders\OrderCapacity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «الطلبات» page (MW-3.0): the KPI tabs (deferred, with the orders whose deadline ends within two
 * hours), search, the branch (owner), pickup or delivery, period, way of paying, source and status
 * filters, and the paginated table, new orders first by deadline. `?order=` opens an order's side
 * panel (MW-3.1) with its decisions (MW-3.2 – MW-3.4).
 */
class ShowMerchantOrders
{
    use AsAction;

    public const int PER_PAGE = 10;

    public const int DUE_SOON_SECONDS = 2 * 3600;

    public function __construct(private readonly OrderCapacity $capacity) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Merchant $merchant, OrderListFilter $filter): array
    {
        $page = ListMerchantOrders::run($actor, $merchant, $filter);
        $page->getCollection()->load('items');
        $split = MerchantOrderPresenter::splitCheckouts($page->getCollection());
        $branch = $actor->branch ?? $filter->branch;

        return [
            'can' => [
                'respond' => Gate::forUser($actor)->allows('respondAny', [Order::class, $merchant]),
                'financials' => $actor->hasPermissionTo(Can::OrdersViewFinancials),
                'handover' => $actor->hasPermissionTo(Can::FulfilmentHandover),
                'acceptance_settings' => $actor->hasPermissionTo(Can::BranchesManage),
                // «بدء التجهيز» after a partial acceptance, before the customer confirms (owner decision, MW-3.2).
                'prepare_partial' => PrepareBeforeCustomerConfirms::enabled(),
            ],
            'filters' => [
                'status' => $filter->tab,
                'search' => $filter->search,
                'branch' => $filter->branch?->public_id,
                'from' => $filter->from?->toDateString(),
                'to' => $filter->to?->toDateString(),
                'payment' => $filter->paymentType?->value,
                'source' => $filter->source?->value,
                'fulfilment' => $filter->fulfilment?->value,
                'recent' => $filter->settledSince === null ? null : ($filter->tab === 'delivered' ? 'month' : 'week'),
            ],
            'branch' => $branch === null ? null : [
                'name' => $branch->name,
                'acceptance_mode' => $branch->acceptance_mode->value,
                'response_hours' => $branch->response_hours,
            ],
            'branches' => $this->branches($merchant)->map(fn (Branch $branch): array => ['public_id' => $branch->public_id, 'name' => $branch->name])->values()->all(),
            'orders' => [
                'data' => array_values($page->getCollection()->map(fn (Order $order): array => MerchantOrderPresenter::row($order, $split))->all()),
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
            ],
        ];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(Can::OrdersView);
    }

    public function asController(ActionRequest $request): Response
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $actor->loadMissing('branch');
        $filter = MerchantOrderFilters::fromRequest($request, $actor, $merchant, self::PER_PAGE);

        return Inertia::render('merchant/orders', [
            ...$this->handle($actor, $merchant, $filter),
            'counts' => Inertia::defer(fn (): array => [
                ...CountMerchantOrders::run($actor, $merchant, $actor->branch === null ? $filter->branch : null),
                'due_soon' => $this->dueSoon($actor, $filter->branch),
                'refreshed_at' => now()->toIso8601String(),
            ]),
            'order' => fn (): ?array => $this->order($request, $actor, $merchant),
        ]);
    }

    /**
     * The side panel of `?order=`, with what its window needs.
     *
     * @return array<string, mixed>|null
     */
    private function order(ActionRequest $request, User $actor, Merchant $merchant): ?array
    {
        $publicId = $request->query('order');

        if (! is_string($publicId)) {
            return null;
        }

        $order = Order::query()->whereBelongsTo($merchant)->where('public_id', $publicId)->firstOrFail();
        ShowOrder::run($actor, $order);
        $order->load(['merchant', 'items.variant.product.category', 'items.variant.product.media']);
        $difference = $order->hold_reason === OrderHoldReason::CapacityChanged ? $this->capacity->overcommitment($order->customer)->dirham() : null;

        return MerchantOrderPresenter::panel($order, Gate::forUser($actor)->allows('viewFinancials', $order), MerchantOrderPresenter::splitCheckouts([$order]), $difference);
    }

    /**
     * New orders whose response window ends within two hours (MW-3.0 «مهلة تقترب»).
     */
    private function dueSoon(User $actor, ?Branch $branch): int
    {
        return Order::query()->visibleTo($actor)
            ->when($branch !== null, fn ($scoped) => $scoped->whereBelongsTo($branch))
            ->whereState('status', NewOrder::class)->whereNull('deadline_paused_at')
            ->where('respond_by', '>', now())->where('respond_by', '<=', now()->addSeconds(self::DUE_SOON_SECONDS))->count();
    }

    /**
     * Every active branch of the store: the owner's branch filter and the targets of a transfer.
     *
     * @return Collection<int, Branch>
     */
    private function branches(Merchant $merchant): Collection
    {
        return $merchant->branches()->where('status', BranchStatus::Active)->orderBy('id')->get();
    }
}
