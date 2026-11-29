<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Data\Catalog\ProductFilter;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Organizations\MerchantStatus;
use App\Models\Product;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Catalog\ProductStatus\Draft;
use App\States\Catalog\ProductStatus\Published;
use App\Support\Database\ContainsText;
use Illuminate\Database\Eloquent\Builder;

/**
 * A product's query scopes: what customers may see, the MW-2.0 KPI tabs and the name/SKU search.
 *
 * @mixin Product
 */
trait HasCatalogScopes
{
    /**
     * Products a customer may see: published, hidden neither by Tayser nor by the store, from an
     * active store, in an active category that is sellable now (a cash-only category vanishes
     * while cash is off).
     *
     * @param  Builder<Product>  $query
     */
    public function scopeVisibleToCustomers(Builder $query, CashPurchaseMode $mode): void
    {
        $query->whereState('status', Published::class)
            ->whereNull('hidden_by_tayser_at')
            ->whereNull('hidden_by_merchant_at')
            ->whereHas('merchant', fn (Builder $merchant) => $merchant->where('status', MerchantStatus::Active))
            ->whereHas('category', function (Builder $category) use ($mode): void {
                $category->where('is_active', true)->where(function (Builder $sellable) use ($mode): void {
                    $sellable->where('installments_allowed', true);

                    match ($mode) {
                        CashPurchaseMode::Off => null,
                        CashPurchaseMode::All => $sellable->orWhere('cash_allowed', true),
                        CashPurchaseMode::SelectedMerchants => $sellable->orWhere(fn (Builder $cash) => $cash
                            ->where('cash_allowed', true)
                            ->whereExists(fn ($merchant) => $merchant->selectRaw('1')->from('merchants')
                                ->whereColumn('merchants.id', 'products.merchant_id')->where('merchants.is_cash_enabled', true))),
                    };
                });
            });
    }

    /**
     * One MW-2.0 KPI tab; "running low" looks at the given branch only when one is given.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeInCatalogTab(Builder $query, string $tab, ?int $branchId = null): void
    {
        $inBranch = fn (Builder $stocks) => $stocks->when($branchId !== null, fn (Builder $scoped) => $scoped->where('branch_id', $branchId));

        match ($tab) {
            ProductFilter::DRAFTS => $query->whereState('status', Draft::class),
            ProductFilter::PUBLISHED => $query->whereState('status', Published::class),
            ProductFilter::ARCHIVED => $query->whereState('status', Archived::class),
            ProductFilter::CASH_ONLY => $query->whereNotState('status', Archived::class)
                ->whereHas('category', fn (Builder $category) => $category->where('installments_allowed', false)),
            ProductFilter::RUNNING_LOW => $query->whereNotState('status', Archived::class)->where(fn (Builder $low) => $low
                ->whereHas('stocks', fn (Builder $stocks) => $inBranch($stocks->runningLow()))
                ->orWhereDoesntHave('stocks', $inBranch)),
            default => $query->whereNotState('status', Archived::class),
        };
    }

    /**
     * Name or SKU contains the search term (MW-2.0 search).
     *
     * @param  Builder<Product>  $query
     */
    public function scopeMatching(Builder $query, ?string $search): void
    {
        $term = trim((string) $search);

        if ($term !== '') {
            $query->where(function (Builder $match) use ($term): void {
                ContainsText::where($match, 'name', $term);
                ContainsText::orWhere($match, 'sku', $term);
            });
        }
    }
}
