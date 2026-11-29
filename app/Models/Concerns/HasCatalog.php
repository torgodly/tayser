<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Bundle;
use App\Models\Product;
use App\Models\ProductImport;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A store's catalogue (Catalog domain): its products, bundles and Excel imports.
 */
trait HasCatalog
{
    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<Bundle, $this>
     */
    public function bundles(): HasMany
    {
        return $this->hasMany(Bundle::class);
    }

    /**
     * @return HasMany<ProductImport, $this>
     */
    public function productImports(): HasMany
    {
        return $this->hasMany(ProductImport::class);
    }
}
