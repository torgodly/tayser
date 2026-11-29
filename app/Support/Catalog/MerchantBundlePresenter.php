<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Actions\Catalog\QuoteBundlePrice;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Plans\PlanDuration;
use App\Models\BranchStock;
use App\Models\Bundle;
use App\Models\Product;

/**
 * One bundle in the MW-2.4 panel: its products, the merchant's own price, what the customer pays
 * (from QuoteBundlePrice), its status and, for an auto-stopped bundle, the product that sold out.
 */
final class MerchantBundlePresenter
{
    /**
     * Needs merchant, products.category, products.media and products.variants.stocks loaded.
     *
     * @return array<string, mixed>
     */
    public static function row(Bundle $bundle): array
    {
        $soldOut = $bundle->status === BundleStatus::AutoStopped
            ? $bundle->products->first(fn (Product $product): bool => MerchantProductPresenter::stocks($product)->sum(fn (BranchStock $stock): int => $stock->available()) === 0)
            : null;

        return [
            'public_id' => $bundle->public_id,
            'name' => $bundle->name,
            'status' => $bundle->status->value,
            'products' => array_values($bundle->products->map(fn (Product $product): array => self::product($product))->all()),
            'image' => $bundle->products->map(fn (Product $product): ?string => MerchantProductPresenter::images($product)[0]['url'] ?? null)->filter()->first(),
            'price' => $bundle->merchant_installment_amount,
            'plan_months' => array_map(fn (PlanDuration $months): int => $months->value, $bundle->planDurations()),
            'quote' => ProductEditorPresenter::quote(QuoteBundlePrice::run($bundle)),
            'stopped_at' => $bundle->status === BundleStatus::Active ? null : ($bundle->auto_stopped_at ?? $bundle->updated_at)->toIso8601String(),
            'sold_out' => $soldOut?->name,
        ];
    }

    /**
     * A product as the bundle picker and the bundle form list it: its name, merchant price and image.
     *
     * @return array{public_id: string, name: string, price: int|null, image: string|null}
     */
    public static function product(Product $product): array
    {
        return [
            'public_id' => $product->public_id,
            'name' => $product->name,
            'price' => $product->category->installments_allowed ? $product->merchant_installment_amount : $product->merchant_cash_amount,
            'image' => MerchantProductPresenter::images($product)[0]['url'] ?? null,
        ];
    }
}
