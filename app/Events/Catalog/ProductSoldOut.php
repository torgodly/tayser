<?php

declare(strict_types=1);

namespace App\Events\Catalog;

use App\Models\Product;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A product's last available piece across all branches was reserved, sold or removed. Bundles
 * containing it stop automatically (MW-2.4).
 */
final class ProductSoldOut implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Product $product) {}
}
