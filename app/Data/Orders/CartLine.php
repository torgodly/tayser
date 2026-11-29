<?php

declare(strict_types=1);

namespace App\Data\Orders;

use App\Models\Branch;
use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money\Lyd;
use LogicException;

/**
 * One cart line as the customer saw it: a variant, or a bundle with the variant picked for each of
 * its products (`components`); the branch it is picked up or sent from, the quantity and the unit
 * price shown (to detect a price change, GS3-05).
 */
final readonly class CartLine
{
    public const int MAX_QUANTITY = 10;

    /**
     * @param  list<ProductVariant>  $components  a bundle line's variants, one per bundle product
     */
    public function __construct(
        public ?ProductVariant $variant,
        public Branch $branch,
        public int $quantity,
        public Lyd $shownUnitPrice,
        public ?Bundle $bundle = null,
        public array $components = [],
    ) {}

    /**
     * @param  list<ProductVariant>  $components
     */
    public static function forBundle(Bundle $bundle, array $components, Branch $branch, int $quantity, Lyd $shownUnitPrice): self
    {
        return new self(null, $branch, $quantity, $shownUnitPrice, $bundle, $components);
    }

    public function isBundle(): bool
    {
        return $this->bundle !== null;
    }

    /**
     * Needs product.merchant (variant) or merchant (bundle) loaded.
     */
    public function merchant(): Merchant
    {
        return $this->bundle->merchant ?? $this->variant()->product->merchant;
    }

    /**
     * The line's name for refusals: the product's or the bundle's.
     */
    public function name(): string
    {
        return $this->bundle->name ?? $this->variant()->product->name;
    }

    /**
     * The variants the line takes from stock, with the pieces of each.
     *
     * @return list<array{variant: ProductVariant, quantity: int}>
     */
    public function stockUnits(): array
    {
        $variants = $this->isBundle() ? $this->components : [$this->variant()];

        return array_map(fn (ProductVariant $variant): array => ['variant' => $variant, 'quantity' => $this->quantity], $variants);
    }

    /**
     * @return list<Product>
     */
    public function products(): array
    {
        return array_map(fn (array $unit): Product => $unit['variant']->product, $this->stockUnits());
    }

    public function variant(): ProductVariant
    {
        return $this->variant ?? throw new LogicException('A bundle line has no single variant.');
    }

    /**
     * @return array{variant_id?: int, bundle_id?: int, component_ids?: list<int>, branch_id: int, quantity: int, unit_amount: int}
     */
    public function toStored(): array
    {
        $item = $this->bundle === null
            ? ['variant_id' => $this->variant()->id]
            : ['bundle_id' => $this->bundle->id, 'component_ids' => array_map(fn (ProductVariant $variant): int => $variant->id, $this->components)];

        return [
            ...$item,
            'branch_id' => $this->branch->id,
            'quantity' => $this->quantity,
            'unit_amount' => $this->shownUnitPrice->dirham(),
        ];
    }
}
