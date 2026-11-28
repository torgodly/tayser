<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Enums\Governance\CashPurchaseMode;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Catalog\CustomerPricing;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The customer-facing presenter of a product (C-3.3): explicit, allow-listed fields and
 * customer prices only. It never carries the rate, the merchant's prices, the cost, the
 * compare-at price or stock counts (rules R2.7, docs/domain.md §8.2).
 */
final readonly class CustomerProductView
{
    /**
     * @param  list<array{public_id: string, options: array<string, string>, in_stock: bool, quote: CustomerPriceQuote}>  $variants
     * @param  list<string>  $images
     */
    private function __construct(
        public Product $product,
        public array $variants,
        public array $images,
    ) {}

    /**
     * Needs merchant, category, variants.stocks and media loaded.
     */
    public static function of(Product $product, CashPurchaseMode $mode): self
    {
        $variants = $product->variants->map(function (ProductVariant $variant) use ($product, $mode): array {
            $variant->setRelation('product', $product);

            return [
                'public_id' => $variant->public_id,
                'options' => $variant->options,
                'in_stock' => $variant->stocks->sum(fn (BranchStock $stock): int => $stock->available()) > 0,
                'quote' => CustomerPricing::quote(PricingTerms::forVariant($variant, $mode)),
            ];
        })->values()->all();

        $images = $product->getMedia(Product::IMAGES)->map(fn (Media $media): string => (string) $media->uuid)->values()->all();

        return new self($product, array_values($variants), array_values($images));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $first = $this->variants[0] ?? null;

        return [
            'public_id' => $this->product->public_id,
            'name' => $this->product->name,
            'description' => $this->product->description,
            'specs' => $this->product->specs,
            'category' => [
                'public_id' => $this->product->category->public_id,
                'name_ar' => $this->product->category->name_ar,
                'name_en' => $this->product->category->name_en,
            ],
            'merchant' => ['public_id' => $this->product->merchant->public_id, 'name' => $this->product->merchant->trade_name],
            'images' => $this->images,
            'in_stock' => collect($this->variants)->contains('in_stock', true),
            'quote' => $first === null ? null : $first['quote']->toArray(),
            'variants' => array_map(fn (array $variant): array => [
                'public_id' => $variant['public_id'],
                'options' => $variant['options'],
                'in_stock' => $variant['in_stock'],
                'quote' => $variant['quote']->toArray(),
            ], $this->variants),
        ];
    }
}
