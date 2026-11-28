<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\CustomerPriceQuote;
use App\Data\Catalog\PricingTerms;
use App\Models\ProductVariant;
use App\Settings\PlatformSettings;
use App\Support\Catalog\CustomerPricing;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The customer's prices for one variant (rules R2.3–R2.7, RP.1): the installment price with the
 * plans on offer and, while cash is open for this store and allowed in the category, the cash
 * price. Orders snapshot this quote at checkout.
 */
class QuoteCustomerPrice
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    public function handle(ProductVariant $variant): CustomerPriceQuote
    {
        $variant->loadMissing(['product.merchant', 'product.category']);

        return CustomerPricing::quote(PricingTerms::forVariant($variant, $this->settings->cash_purchase_mode));
    }
}
