<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Actions\Catalog\QuoteCustomerPrice;
use App\Enums\Governance\CashPurchaseMode;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SaleSession;
use App\Models\User;
use App\Support\Sales\SalePresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The in-store cart's search (MW-1.2 «بيع جديد · السلة»): by name or SKU (a barcode reader types the SKU), the
 * store's products customers can buy on installments that are in stock at the seller's branch, with today's
 * installment price and the units on hand.
 */
class SearchSellableVariants
{
    use AsAction;

    public const int LIMIT = 8;

    /**
     * @return list<array{public_id: string, name: string, options: string|null, sku: string|null, category: string|null, image: string|null, unit_amount: int, available: int}>
     */
    public function handle(User $seller, Branch $branch, string $search): array
    {
        Gate::forUser($seller)->authorize('create', [SaleSession::class, $branch]);
        $term = trim($search);

        if ($term === '') {
            return [];
        }

        $variants = ProductVariant::query()
            ->whereHas('product', fn (Builder $product) => $product->where('merchant_id', $branch->merchant_id)
                ->visibleToCustomers(CashPurchaseMode::Off)
                ->where(fn (Builder $match) => $match->matching($term)->orWhereHas('variants', fn (Builder $variant) => $variant->where('sku', $term))))
            ->whereHas('stocks', fn (Builder $stock) => $stock->whereBelongsTo($branch)->where('is_available', true)->whereColumn('quantity', '>', 'reserved'))
            ->with(['product.merchant', 'product.category', 'product.media', 'stocks' => fn ($stocks) => $stocks->whereBelongsTo($branch)])
            ->orderBy('product_id')->orderBy('position')->limit(self::LIMIT)->get();

        return array_values($variants->map(fn (ProductVariant $variant): array => self::row($variant))
            ->filter(fn (array $row): bool => $row['unit_amount'] > 0)->all());
    }

    /**
     * @return array{public_id: string, name: string, options: string|null, sku: string|null, category: string|null, image: string|null, unit_amount: int, available: int}
     */
    private static function row(ProductVariant $variant): array
    {
        /** @var Product $product */
        $product = $variant->product;
        $stock = $variant->stocks->first();

        return [
            'public_id' => $variant->public_id,
            'name' => $product->name,
            'options' => $variant->options === [] ? null : implode(' · ', $variant->options),
            'sku' => $variant->sku ?? $product->sku,
            'category' => $product->category->name(),
            'image' => SalePresenter::image($product),
            'unit_amount' => QuoteCustomerPrice::run($variant)->installmentPrice?->dirham() ?? 0,
            'available' => $stock instanceof BranchStock ? $stock->available() : 0,
        ];
    }
}
