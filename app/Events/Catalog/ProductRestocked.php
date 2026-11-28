<?php

declare(strict_types=1);

namespace App\Events\Catalog;

use App\Models\Product;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A sold-out product has available pieces again; bundles it stopped may resume (MW-2.4).
 */
final class ProductRestocked implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Product $product) {}
}
