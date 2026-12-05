<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\PlanOffer;
use App\Data\Catalog\ProductFilter;
use App\Enums\Catalog\ProductImportStatus;
use App\Enums\Identity\Permissions\MerchantPermission as Can;
use App\Enums\Plans\PlanDuration;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductImport;
use App\Models\User;
use App\States\Catalog\ProductStatus\Archived;
use App\Support\Catalog\MerchantBundlePresenter;
use App\Support\Catalog\MerchantProductPresenter;
use App\Support\Catalog\OpenOrders;
use App\Support\Catalog\ProductEditorPresenter;
use App\Support\Catalog\ProductImportPresenter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «المنتجات» page (MW-2.0): the KPI tabs (deferred), search, category and (for the owner) branch
 * filters, and the paginated product table. The open panels come from the URL: a product's quick
 * edit or edit panels (`?product=`), the pre-publish review (`?review=`) and an Excel import
 * (`?import=`); the bundles panel and its product picker load only when asked. A seller while the
 * operations setting `sellers_see_product_prices` is off gets no price fields and cannot sort by price
 * (`can.prices` false).
 */
class ShowMerchantProducts
{
    use AsAction;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Merchant $merchant, ProductFilter $filter): array
    {
        $page = ListMerchantProducts::run($actor, $merchant, $filter);
        $storeActive = $merchant->isActive();
        $withPrices = $this->seesPrices($actor, $merchant);

        return [
            'store' => ['status' => $merchant->status->value],
            'can' => [
                'manage' => $actor->hasPermissionTo(Can::ProductsManage),
                'stock' => $actor->hasPermissionTo(Can::StockManage),
                'prices' => $withPrices,
            ],
            'filters' => [
                'tab' => $filter->tab,
                'search' => $filter->search,
                'category' => $filter->category?->public_id,
                'branch' => $filter->branch?->public_id,
                'sort' => $filter->sort,
            ],
            'branches' => $this->branches($actor, $merchant)->map(fn (Branch $branch): array => ['public_id' => $branch->public_id, 'name' => $branch->name])->values()->all(),
            'categories' => $this->categories(),
            'offered_months' => array_map(fn (PlanDuration $months): int => $months->value, $merchant->offeredPlanDurations()),
            'products' => [
                'data' => array_values($page->getCollection()->map(fn (Product $product): array => MerchantProductPresenter::row($product, $storeActive, $withPrices))->all()),
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
            ],
        ];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(Can::ProductsView);
    }

    public function asController(ActionRequest $request): Response
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $filter = $this->filter($request, $actor, $merchant);

        return Inertia::render('merchant/products', [
            ...$this->handle($actor, $merchant, $filter),
            'counts' => Inertia::defer(fn (): array => [
                ...CountMerchantProducts::run($actor, $merchant),
                'refreshed_at' => now()->toIso8601String(),
            ]),
            'setup' => fn (): ?array => $merchant->products()->exists() ? null : $this->setup($merchant),
            'product' => fn (): ?array => $this->product($request, $actor, $merchant, 'product'),
            'review' => fn (): ?array => $this->review($request, $actor, $merchant),
            'import' => fn (): ?array => $this->import($request, $actor, $merchant),
            'last_import' => fn (): ?array => $this->lastImport($actor, $merchant),
            'bundles' => Inertia::optional(fn (): array => $this->bundles($actor, $merchant)),
        ]);
    }

    /**
     * The «الباقات» panel: every bundle, how many are active out of the limit, and the products a
     * bundle may hold (not archived), each saying why it would stop the bundle (a draft, hidden or sold out).
     *
     * @return array<string, mixed>
     */
    private function bundles(User $actor, Merchant $merchant): array
    {
        $bundles = OpenOrders::countOnBundles(ListMerchantBundles::run($actor, $merchant)->load(['media', 'merchant', 'products.category', 'products.media', 'products.variants.stocks']));
        $withPrices = $this->seesPrices($actor, $merchant);
        $candidates = $merchant->products()->whereNotState('status', Archived::class)->with(['category', 'media', 'variants.stocks'])->orderBy('name')->get();

        return [
            'list' => array_values($bundles->map(fn (Bundle $bundle): array => MerchantBundlePresenter::row($bundle, $withPrices))->all()),
            'active' => $bundles->filter(fn (Bundle $bundle): bool => $bundle->isActive())->count(),
            'max' => Bundle::MAX_ACTIVE_PER_MERCHANT,
            'candidates' => array_values($candidates->map(fn (Product $product): array => MerchantBundlePresenter::candidate($product, $withPrices))->all()),
        ];
    }

    private function filter(ActionRequest $request, User $actor, Merchant $merchant): ProductFilter
    {
        $tab = $request->query('stock') === 'low' ? ProductFilter::RUNNING_LOW : $request->query('tab');
        $category = $request->query('category');
        $branch = $request->query('branch');
        $sort = $request->query('sort');

        return new ProductFilter(
            tab: is_string($tab) && in_array($tab, ProductFilter::TABS, true) ? $tab : ProductFilter::ALL,
            search: is_string($request->query('search')) ? mb_substr($request->query('search'), 0, 100) : null,
            perPage: 8,
            category: is_string($category) ? Category::query()->where('public_id', $category)->firstOrFail() : null,
            branch: $actor->branch_id === null && is_string($branch) ? $merchant->branches()->where('public_id', $branch)->firstOrFail() : null,
            sort: is_string($sort) && in_array($sort, ProductFilter::SORTS, true) && $this->seesPrices($actor, $merchant) ? $sort : null,
        );
    }

    private function seesPrices(User $actor, Merchant $merchant): bool
    {
        return Gate::forUser($actor)->allows('viewPrices', [Product::class, $merchant]);
    }

    /**
     * Branch-bound staff see their own branch; the owner sees every branch.
     *
     * @return Collection<int, Branch>
     */
    private function branches(User $actor, Merchant $merchant): Collection
    {
        return $merchant->branches()->when($actor->branch_id !== null, fn ($scoped) => $scoped->whereKey($actor->branch_id))->orderBy('id')->get();
    }

    /**
     * @return list<array{public_id: string, name: string, installments_allowed: bool, cash_allowed: bool}>
     */
    private function categories(): array
    {
        return array_values(Category::query()->where('is_active', true)->orderBy('id')->get()->map(fn (Category $category): array => [
            'public_id' => $category->public_id,
            'name' => $category->name(),
            'installments_allowed' => $category->installments_allowed,
            'cash_allowed' => $category->cash_allowed,
        ])->all());
    }

    /**
     * «خطوتان وتبدأ البيع» for a store without products: whether its transfer account is ready.
     *
     * @return array{transfer_account: array{bank: string, last4: string}|null}
     */
    private function setup(Merchant $merchant): array
    {
        $account = $merchant->activeTransferAccount()->with('bank')->first();

        return ['transfer_account' => $account === null ? null : ['bank' => $account->bank->name, 'last4' => $account->iban_last4]];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function product(ActionRequest $request, User $actor, Merchant $merchant, string $key): ?array
    {
        $publicId = $request->query($key);

        if (! is_string($publicId) || ! $actor->hasPermissionTo(Can::ProductsManage)) {
            return null; // the panels edit; read-only staff are never offered them
        }

        $product = $merchant->products()->where('public_id', $publicId)->firstOrFail();
        Gate::forUser($actor)->authorize('view', $product);

        return ProductEditorPresenter::details($actor, $product, $merchant->branches()->orderBy('id')->get());
    }

    /**
     * @return array<string, mixed>|null
     */
    private function review(ActionRequest $request, User $actor, Merchant $merchant): ?array
    {
        $publicId = $request->query('review');

        if (! is_string($publicId) || ! $actor->hasPermissionTo(Can::ProductsManage)) {
            return null;
        }

        $product = $merchant->products()->with('variants.stocks')->where('public_id', $publicId)->firstOrFail();
        $review = ReviewProductPublication::run($actor, $product);

        return [
            'public_id' => $product->public_id,
            'name' => $product->name,
            'status' => $product->status->getValue(),
            'ready' => $review->isReady(),
            'conditions' => $review->conditions,
            'installments' => $product->category->installments_allowed,
            'category' => $product->category->name(),
            'price' => $product->category->installments_allowed ? $product->merchant_installment_amount : $product->merchant_cash_amount,
            'quote' => ProductEditorPresenter::quote($review->quote),
            'months' => array_map(fn (PlanOffer $plan): int => $plan->months->value, $review->quote->plans),
            'stock' => MerchantProductPresenter::stocks($product)->sum('quantity'),
            'images' => $product->getMedia(Product::IMAGES)->count(),
        ];
    }

    /**
     * The store's latest import of the past week that left rows to fix, for the list's «آخر استيراد» notice
     * (MW-2.3): it links to the import's page and its errors file. Only for staff who import, and not once they
     * dismissed it after that import (DismissLastImportNotice).
     *
     * @return array{public_id: string, file_name: string|null, error_rows: int}|null
     */
    private function lastImport(User $actor, Merchant $merchant): ?array
    {
        if (! $actor->hasPermissionTo(Can::ProductsManage)) {
            return null;
        }

        $import = ProductImport::query()->whereBelongsTo($merchant)->with('media')
            ->whereIn('status', [ProductImportStatus::Partial, ProductImportStatus::Failed])
            ->where('error_rows', '>', 0)
            ->where('created_at', '>=', now()->subWeek())
            ->when($actor->import_notice_dismissed_at !== null, fn ($recent) => $recent->where('created_at', '>', $actor->import_notice_dismissed_at))
            ->latest('id')->first();

        return $import === null ? null : [
            'public_id' => $import->public_id,
            'file_name' => ProductImportPresenter::originalName($import->getFirstMedia(ProductImport::SOURCE)),
            'error_rows' => $import->error_rows,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function import(ActionRequest $request, User $actor, Merchant $merchant): ?array
    {
        $publicId = $request->query('import');

        if (! is_string($publicId)) {
            return null;
        }

        $import = ProductImport::query()->whereBelongsTo($merchant)->where('public_id', $publicId)->firstOrFail();
        Gate::forUser($actor)->authorize('view', $import);

        return ProductImportPresenter::details($import);
    }
}
