<?php

declare(strict_types=1);

namespace App\States\Catalog\ProductStatus;

use App\Models\Product;
use Spatie\ModelStates\Attributes\AllowTransition;
use Spatie\ModelStates\Attributes\DefaultState;
use Spatie\ModelStates\State;

/**
 * A product's lifecycle (MW-2.0–2.2): drafts are prepared, published products are on sale
 * without Tayser approval (rules R2.2), archived products leave the store and can be restored:
 * published again, or back to a draft (RestoreProduct) to be completed first.
 *
 * @extends State<Product>
 */
#[DefaultState(Draft::class)]
#[AllowTransition(Draft::class, Published::class)]
#[AllowTransition(Draft::class, Archived::class)]
#[AllowTransition(Published::class, Archived::class)]
#[AllowTransition(Archived::class, Published::class)]
#[AllowTransition(Archived::class, Draft::class)]
abstract class ProductStatus extends State
{
    public function label(?string $locale = null): string
    {
        return (string) __('enums.product_status.'.static::getMorphClass(), [], $locale);
    }

    public function isOnSale(): bool
    {
        return false;
    }
}
