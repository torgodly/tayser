<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Actions\Catalog\QuoteBundlePrice;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Plans\PlanDuration;
use App\Models\BranchStock;
use App\Models\Bundle;
use App\Models\Product;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Catalog\ProductStatus\Draft;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One bundle in the MW-2.4 panel: its products, the merchant's own price, what the customer pays
 * (from QuoteBundlePrice), its status and, for an auto-stopped bundle, the product that sold out,
 * its own images and the open orders that keep their price when it stops («الطلبات القائمة»).
 * Without prices (a seller while `sellers_see_product_prices` is off) no price or quote is sent.
 */
final class MerchantBundlePresenter
{
    /**
     * Needs media, merchant, products.category, products.media and products.variants.stocks loaded,
     * and open_orders_count (OpenOrders::countOnBundles).
     *
     * @return array<string, mixed>
     */
    public static function row(Bundle $bundle, bool $withPrices): array
    {
        $stoppedBy = $bundle->status === BundleStatus::AutoStopped
            ? $bundle->products->map(fn (Product $product): array => ['product' => $product, 'reason' => self::unavailability($product)])->first(fn (array $item): bool => $item['reason'] !== null)
            : null;

        return [
            'public_id' => $bundle->public_id,
            'name' => $bundle->name,
            'status' => $bundle->status->value,
            'products' => array_values($bundle->products->map(fn (Product $product): array => self::product($product, $withPrices))->all()),
            'images' => self::images($bundle),
            'image' => self::images($bundle)[0]['url'] ?? $bundle->products->map(fn (Product $product): ?string => MerchantProductPresenter::images($product)[0]['url'] ?? null)->filter()->first(),
            'open_orders' => (int) $bundle->open_orders_count,
            ...($withPrices ? ['price' => $bundle->merchant_installment_amount, 'quote' => ProductEditorPresenter::quote(QuoteBundlePrice::run($bundle))] : []),
            'plan_months' => array_map(fn (PlanDuration $months): int => $months->value, $bundle->planDurations()),
            'stopped_at' => $bundle->status === BundleStatus::Active ? null : ($bundle->auto_stopped_at ?? $bundle->updated_at)->toIso8601String(),
            'sold_out' => $stoppedBy === null ? null : $stoppedBy['product']->name,
            'stop_reason' => $stoppedBy['reason'] ?? null,
        ];
    }

    /**
     * Why a product would stop a bundle (ADR 0006 Catalog §11): not published yet, archived, hidden
     * (by Tayser or the store), or sold out at every branch; null while it is on sale. Needs
     * variants.stocks loaded.
     */
    public static function unavailability(Product $product): ?string
    {
        return match (true) {
            $product->status->equals(Archived::class) => 'archived',
            $product->status->equals(Draft::class) => 'draft',
            $product->isHiddenByTayser() || $product->isHiddenByMerchant() => 'hidden',
            MerchantProductPresenter::stocks($product)->sum(fn (BranchStock $stock): int => $stock->available()) === 0 => 'sold_out',
            default => null,
        };
    }

    /**
     * A product the bundle picker offers, with why it would stop the bundle (shown disabled).
     *
     * @return array{public_id: string, name: string, price?: int|null, image: string|null, unavailable: string|null}
     */
    public static function candidate(Product $product, bool $withPrices): array
    {
        return [...self::product($product, $withPrices), 'unavailable' => self::unavailability($product)];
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
     * @return array{public_id: string, name: string, price?: int|null, image: string|null}
     */
    public static function product(Product $product, bool $withPrices): array
    {
        return [
            'public_id' => $product->public_id,
            'name' => $product->name,
            ...($withPrices ? ['price' => MerchantProductPresenter::price($product)] : []),
            'image' => MerchantProductPresenter::images($product)[0]['url'] ?? null,
        ];
    }
}
