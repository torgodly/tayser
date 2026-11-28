<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\CustomerProductView;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Product;
use App\Settings\PlatformSettings;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * One product page for a customer (C-3.3). A hidden, unpublished or otherwise unsellable product
 * does not exist for customers.
 */
class ShowCustomerProduct
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    public function handle(string $publicId): CustomerProductView
    {
        $mode = $this->settings->cash_purchase_mode;

        $product = Product::query()
            ->visibleToCustomers($mode)
            ->where('public_id', $publicId)
            ->with(['merchant', 'category', 'variants.stocks', 'media'])
            ->first() ?? throw new CatalogRefusal(CatalogRefusalReason::ProductNotVisible);

        return CustomerProductView::of($product, $mode);
    }
}
