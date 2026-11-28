<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\CustomerPriceQuote;
use App\Data\Catalog\PricingTerms;
use App\Models\Bundle;
use App\Settings\PlatformSettings;
use App\Support\Catalog\CustomerPricing;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The customer's prices for a bundle, from the bundle's own merchant prices and plan lengths
 * (MW-2.4 installment preview). Each way of paying needs every item's category to allow it.
 */
class QuoteBundlePrice
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    public function handle(Bundle $bundle): CustomerPriceQuote
    {
        $bundle->loadMissing(['merchant', 'products.category']);

        return CustomerPricing::quote(PricingTerms::forBundle($bundle, $this->settings->cash_purchase_mode));
    }
}
