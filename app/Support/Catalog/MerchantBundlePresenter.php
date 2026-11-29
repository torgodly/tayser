<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Actions\Catalog\QuoteBundlePrice;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Plans\PlanDuration;
use App\Models\BranchStock;
use App\Models\Bundle;
use App\Models\Product;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One bundle in the MW-2.4 panel: its products, the merchant's own price, what the customer pays
 * (from QuoteBundlePrice), its status and, for an auto-stopped bundle, the product that sold out,
 * its own images and the open orders that keep their price when it stops («الطلبات القائمة»).
 */
final class MerchantBundlePresenter
{
    /**
     * Needs media, merchant, products.category, products.media and products.variants.stocks loaded,
     * and open_orders_count (OpenOrders::countOnBundles).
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
            'images' => self::images($bundle),
            'image' => self::images($bundle)[0]['url'] ?? $bundle->products->map(fn (Product $product): ?string => MerchantProductPresenter::images($product)[0]['url'] ?? null)->filter()->first(),
            'open_orders' => (int) $bundle->open_orders_count,
            'price' => $bundle->merchant_installment_amount,
            'plan_months' => array_map(fn (PlanDuration $months): int => $months->value, $bundle->planDurations()),
            'quote' => ProductEditorPresenter::quote(QuoteBundlePrice::run($bundle)),
            'stopped_at' => $bundle->status === BundleStatus::Active ? null : ($bundle->auto_stopped_at ?? $bundle->updated_at)->toIso8601String(),
            'sold_out' => $soldOut?->name,
        ];
    }

    /**
     * The bundle's own images with their authorized URLs (merchant.bundles.images.show).
     *
     * @return list<array{uuid: string, name: string, size: int, url: string}>
     */
    public static function images(Bundle $bundle): array
    {
        return array_values($bundle->getMedia(Bundle::IMAGES)->map(fn (Media $media): array => [
            'uuid' => $media->uuid,
            'name' => ProductImportPresenter::originalName($media) ?? $media->file_name,
            'size' => $media->size,
            'url' => route('merchant.bundles.images.show', [$bundle, $media->uuid]),
        ])->all());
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
