<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Enums\Catalog\StockLevel;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\States\Catalog\ProductStatus\Archived;
use App\States\Catalog\ProductStatus\Draft;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The MW-2.0 product table rows: what a merchant sees of each product, in explicit fields. The
 * price is the merchant's own (the installment price, or the cash price in a cash-only category);
 * stock is the available quantity after reservations, in the branch scope the list loaded. Without
 * prices (a seller while `sellers_see_product_prices` is off) the row has no price fields at all.
 */
final class MerchantProductPresenter
{
    /**
     * Needs category, media and variants.stocks loaded.
     *
     * @return array<string, mixed>
     */
    public static function row(Product $product, bool $storeActive, bool $withPrices): array
    {
        $stocks = self::stocks($product);
        $first = $product->variants->first();

        return [
            'public_id' => $product->public_id,
            'name' => $product->name,
            'sku' => $product->sku,
            'options' => $product->variants->count() === 1 && $first !== null && $first->options !== [] ? $first->optionsLabel() : null,
            'variants_count' => $product->variants->count(),
            'image' => self::images($product)[0]['url'] ?? null,
            'category' => ['public_id' => $product->category->public_id, 'name' => $product->category->name()],
            ...($withPrices ? ['price' => self::price($product), 'price_change' => self::priceChange($product)] : []),
            'status' => $product->status->getValue(),
            'hidden_by_store' => $product->isHiddenByMerchant(),
            'visibility' => self::visibility($product, $storeActive, $stocks),
            'installments' => $product->category->is_active && $product->category->installments_allowed,
            'stock' => [
                'available' => $stocks->sum(fn (BranchStock $stock): int => $stock->available()),
                'reserved' => $stocks->sum('reserved'),
                'tracked' => $stocks->isNotEmpty(),
                'low' => self::lowest($product),
            ],
        ];
    }

    /**
     * The scarcest stock line that makes the product «قاربت على النفاد» (fewer than 3 available at one
     * branch for one variant, the same basis as the running-low tab), with its branch and options;
     * null when no line is low. Needs variants.stocks.branch loaded.
     *
     * @return array{available: int, branch: string, variant: string|null}|null
     */
    public static function lowest(Product $product): ?array
    {
        $lines = $product->variants->flatMap(fn (ProductVariant $variant): Collection => $variant->stocks
            ->map(fn (BranchStock $stock): array => ['stock' => $stock, 'variant' => $variant]));
        $low = $lines->filter(fn (array $line): bool => $line['stock']->available() < StockLevel::LOW_THRESHOLD)
            ->sortBy(fn (array $line): int => $line['stock']->available())->first();

        if ($low === null) {
            return null;
        }

        return [
            'available' => $low['stock']->available(),
            'branch' => $low['stock']->branch->name,
            'variant' => $product->variants->count() > 1 && $low['variant']->options !== [] ? $low['variant']->optionsLabel() : null,
        ];
    }

    /**
     * The store's own price the lists show: the installment price, or the cash price in a cash-only category.
     */
    public static function price(Product $product): ?int
    {
        return $product->category->installments_allowed ? $product->merchant_installment_amount : $product->merchant_cash_amount;
    }

    /**
     * The last merchant price change (MW-2.0 «تم تحديث السعر» row badge): when, and the price the
     * row showed before it (installment, or cash in a cash-only category).
     *
     * @return array{at: string, previous_price: int|null}|null
     */
    public static function priceChange(Product $product): ?array
    {
        if ($product->price_changed_at === null) {
            return null;
        }

        return [
            'at' => $product->price_changed_at->toIso8601String(),
            'previous_price' => $product->category->installments_allowed ? $product->previous_installment_amount : $product->previous_cash_amount,
        ];
    }

    /**
     * The product's images with their authorized URLs (merchant.products.images.show).
     *
     * @return list<array{uuid: string, name: string, size: int, url: string}>
     */
    public static function images(Product $product): array
    {
        return array_values($product->getMedia(Product::IMAGES)->map(fn (Media $media): array => [
            'uuid' => $media->uuid,
            'name' => ProductImportPresenter::originalName($media) ?? $media->file_name,
            'size' => $media->size,
            'url' => route('merchant.products.images.show', [$product, $media->uuid]),
        ])->all());
    }

    /**
     * What customers see of the product: a draft or archive, Tayser's hiding, the store's own hiding, a published product
     * waiting for the store's activation, or one hidden because it sold out everywhere.
     *
     * @param  Collection<int, BranchStock>  $stocks
     */
    public static function visibility(Product $product, bool $storeActive, Collection $stocks): string
    {
        return match (true) {
            $product->status->equals(Draft::class) => 'draft',
            $product->status->equals(Archived::class) => 'archived',
            $product->isHiddenByTayser() => 'hidden',
            $product->isHiddenByMerchant() => 'store_hidden',
            ! $storeActive => 'after_activation',
            $stocks->sum(fn (BranchStock $stock): int => $stock->available()) === 0 => 'auto_hidden',
            default => 'published',
        };
    }

    /**
     * @return Collection<int, BranchStock>
     */
    public static function stocks(Product $product): Collection
    {
        return $product->variants->flatMap(fn (ProductVariant $variant): Collection => $variant->stocks)->values();
    }
}
