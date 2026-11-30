<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Actions\Catalog\CountMerchantProducts;
use App\Actions\Orders\CountMerchantOrders;
use App\Actions\Orders\ListMerchantOrders;
use App\Actions\Orders\SummarizeMerchantSales;
use App\Data\Catalog\ProductFilter;
use App\Data\Orders\OrderListFilter;
use App\Enums\Identity\Permissions\MerchantPermission as Can;
use App\Enums\Organizations\MerchantStatus;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Orders\OrderStatus\NewOrder;
use App\Support\Dashboard\HomeTrends;
use App\Support\Dashboard\StoreActivationSteps;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The merchant home (MW-1.0): the greeting and store state at once, then (deferred) the KPI cards, «يحتاج إجراء»,
 * today's orders and, for staff who see money, the 12-month sales chart and the top products. The owner may show
 * one branch or all; branch-bound staff see their branch. Sellers see no money (MW-1.0 «البائع»).
 */
class ShowMerchantDashboard
{
    use AsAction;

    public const int TODAY_ORDERS = 4;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $user, Merchant $merchant, ?Branch $branch = null): array
    {
        $user->loadMissing('branch');

        return [
            'greeting' => [
                // The full name: the client greets by the given name, keeping «عبد …» compounds whole (lib/person-name.ts).
                'name' => trim($user->name),
                'organization' => $merchant->displayName(),
                'branch' => ($branch ?? $user->branch)?->name,
                'today' => CarbonImmutable::now(OrderListFilter::TIMEZONE)->toDateString(),
            ],
            'store' => ['status' => $merchant->status->value, 'suspension_reason' => $merchant->suspension_reason],
            'activation' => $merchant->status === MerchantStatus::PendingActivation ? StoreActivationSteps::for($merchant) : null,
            // The home tour (MW-1.0 4103:43398) runs once per user, on any device (DismissHomeTour).
            'tour_seen' => $user->home_tour_seen_at !== null,
            'is_first_day' => $merchant->isActive() && Order::query()->whereBelongsTo($merchant)->doesntExist(),
            'branches' => $this->branches($user, $merchant),
            'selected_branch' => $branch?->public_id,
            'can' => [
                'financials' => $user->hasPermissionTo(Can::OrdersViewFinancials),
                'installments' => $this->seesInstallments($user, $merchant),
                'sell' => $user->hasPermissionTo(Can::SalesCreate),
                'orders' => $user->hasPermissionTo(Can::OrdersView),
            ],
        ];
    }

    /**
     * The KPI cards: orders waiting and ready, this month's installments and sales.
     *
     * @return array<string, mixed>
     */
    private function kpis(User $user, Merchant $merchant, ?Branch $branch): array
    {
        $orders = CountMerchantOrders::run($user, $merchant, $branch);
        $installments = $this->seesInstallments($user, $merchant) ? SummarizeHomeInstallments::run($user, $merchant, $branch)['expected'] : null;

        return [
            'new' => $orders['new'],
            'new_yesterday' => $this->waitingAt($user, $branch, CarbonImmutable::now()->subDay()),
            'ready' => $orders['ready'],
            'ready_today' => Order::query()->visibleTo($user)->when($branch !== null, fn ($scoped) => $scoped->whereBelongsTo($branch))
                ->where('ready_at', '>=', CarbonImmutable::now(OrderListFilter::TIMEZONE)->startOfDay()->utc())->count(),
            'installments' => $installments,
            'trend' => [
                ...HomeTrends::orders($user, $branch),
                'sales' => $user->hasPermissionTo(Can::OrdersViewFinancials) ? HomeTrends::sales($user, $branch) : null,
                'installments' => $installments === null ? null : HomeTrends::installments($user, $branch),
            ],
        ];
    }

    /**
     * Orders that were waiting for an answer at a moment (received by then, not yet accepted or closed), so «من أمس»
     * compares the same metric as the «طلبات جديدة» card: waiting now against waiting this time yesterday.
     */
    private function waitingAt(User $user, ?Branch $branch, CarbonImmutable $moment): int
    {
        return Order::query()->visibleTo($user)->when($branch !== null, fn ($scoped) => $scoped->whereBelongsTo($branch))
            ->where('created_at', '<=', $moment)
            ->where(fn ($open) => $open->whereNull('accepted_at')->orWhere('accepted_at', '>', $moment))
            ->where(fn ($open) => $open->whereNull('closed_at')->orWhere('closed_at', '>', $moment))
            ->count();
    }

    /**
     * «يحتاج إجراء»: orders waiting for an answer (with their deadline), installments in their second attempt, and
     * products running low. Each task only for staff who may open its page.
     *
     * @return list<array{key: string, count: int, references: list<string>, respond_by: string|null, stock?: array{product: string, available: int, reserved: int}|null}>
     */
    private function tasks(User $user, Merchant $merchant, ?Branch $branch): array
    {
        $tasks = [];

        if ($user->hasPermissionTo(Can::OrdersView)) {
            $waiting = Order::query()->visibleTo($user)->when($branch !== null, fn ($scoped) => $scoped->whereBelongsTo($branch))
                ->whereState('status', NewOrder::class)->orderBy('respond_by')->orderBy('id');
            $first = (clone $waiting)->limit(2)->get(['reference', 'respond_by']);
            $tasks[] = ['key' => 'awaiting_reply', 'count' => $waiting->count(), 'references' => array_values(array_filter($first->pluck('reference')->all(), is_string(...))), 'respond_by' => $first->first()?->respond_by->toIso8601String()];
        }

        if ($this->seesInstallments($user, $merchant)) {
            $notDeducted = SummarizeHomeInstallments::run($user, $merchant, $branch)['not_deducted'];
            $tasks[] = ['key' => 'installments_not_deducted', 'count' => $notDeducted['count'], 'references' => $notDeducted['first'] === null ? [] : [$notDeducted['first']], 'respond_by' => null];
        }

        if ($user->hasPermissionTo(Can::ProductsView)) {
            $low = CountMerchantProducts::run($user, $merchant)[ProductFilter::RUNNING_LOW];
            $tasks[] = ['key' => 'running_low', 'count' => $low, 'references' => [], 'respond_by' => null, 'stock' => $low === 0 ? null : $this->lowStock($user, $merchant)];
        }

        return array_values(array_filter($tasks, fn (array $task): bool => $task['count'] > 0));
    }

    /**
     * Today's orders (Tripoli day), newest first: reference, first product, customer, the store's price for staff
     * who see money, and status.
     *
     * @return array{total: int, rows: list<array<string, mixed>>}
     */
    private function todayOrders(User $user, Merchant $merchant, ?Branch $branch): array
    {
        $page = ListMerchantOrders::run($user, $merchant, new OrderListFilter(
            branch: $branch,
            from: CarbonImmutable::now(OrderListFilter::TIMEZONE)->startOfDay(),
            perPage: self::TODAY_ORDERS,
        ));
        $orders = $page->getCollection()->load('items');
        $financials = $user->hasPermissionTo(Can::OrdersViewFinancials);

        return [
            'total' => $page->total(),
            'rows' => array_values($orders->map(fn (Order $order): array => [
                'public_id' => $order->public_id,
                'reference' => $order->reference,
                'product' => $order->items->first()?->name,
                'customer' => $order->customer->shopperDisplayName(),
                'amount' => $financials ? $order->merchant_total_amount : null,
                'status' => $order->status->getValue(),
                // The offline window's «اقبله خلال 23 ساعة» (MW-1.0 4113:18031) for orders waiting for a reply.
                'respond_by' => $order->status instanceof NewOrder ? $order->respond_by->toIso8601String() : null,
            ])->all()),
        ];
    }

    /**
     * The first product running low in the user's scope, for «سامسونج A55: بقيت قطعتان، والطلبات المحجوزة 3»
     * (4103:40214); null when only a product without any stock row is low.
     *
     * @return array{product: string, available: int, reserved: int}|null
     */
    private function lowStock(User $user, Merchant $merchant): ?array
    {
        $row = BranchStock::query()->runningLow()->with('variant.product')
            ->whereHas('variant.product', fn ($product) => $product->whereBelongsTo($merchant)->whereNotState('status', Archived::class))
            ->when($user->branch_id !== null, fn ($scoped) => $scoped->where('branch_id', $user->branch_id))
            ->orderBy('id')->first();

        return $row === null ? null : ['product' => $row->variant->product->name, 'available' => $row->available(), 'reserved' => $row->reserved];
    }

    private function seesInstallments(User $user, Merchant $merchant): bool
    {
        return Gate::forUser($user)->allows('viewHomeSummary', [InstallmentPlan::class, $merchant]);
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(Can::DashboardView);
    }

    public function asController(ActionRequest $request): Response
    {
        [$user, $merchant] = PortalContext::merchantStaff($request);
        $branch = $this->selectedBranch($request, $user, $merchant);

        return Inertia::render('merchant/dashboard', [
            ...$this->handle($user, $merchant, $branch),
            'kpis' => Inertia::defer(fn (): array => $this->kpis($user, $merchant, $branch), 'home'),
            'tasks' => Inertia::defer(fn (): array => $this->tasks($user, $merchant, $branch), 'home'),
            'today_orders' => $user->hasPermissionTo(Can::OrdersView)
                ? Inertia::defer(fn (): array => $this->todayOrders($user, $merchant, $branch), 'home')
                : null,
            'sales' => $user->hasPermissionTo(Can::OrdersViewFinancials)
                ? Inertia::defer(fn (): array => SummarizeMerchantSales::run($user, $merchant, $branch), 'charts')
                : null,
        ]);
    }

    /**
     * @return list<array{public_id: string, name: string}>
     */
    private function branches(User $user, Merchant $merchant): array
    {
        if ($user->branch_id !== null || ! $user->hasPermissionTo(Can::BranchesViewAll)) {
            return [];
        }

        return array_values($merchant->branches()->orderBy('id')->get(['public_id', 'name'])
            ->map(fn (Branch $branch): array => ['public_id' => $branch->public_id, 'name' => $branch->name])->all());
    }

    /**
     * The branch the owner chose (`?branch=`); branch-bound staff always see their own branch.
     */
    private function selectedBranch(ActionRequest $request, User $user, Merchant $merchant): ?Branch
    {
        $publicId = $request->query('branch');

        if ($user->branch_id !== null || ! is_string($publicId) || $publicId === '') {
            return null;
        }

        return $merchant->branches()->where('public_id', $publicId)->firstOrFail();
    }
}
