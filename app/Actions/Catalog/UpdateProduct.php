<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Catalog\ProductDetails;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Product;
use App\Models\User;
use App\Support\Catalog\ProductGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Edits a product (MW-2.1). A new price is live at once for new orders only; orders already
 * sent keep their snapshot. A price change above 30% needs the merchant's confirmation but
 * never blocks (MW-2.0 «تنبيه سعر»). Price changes are audited with before and after.
 */
class UpdateProduct
{
    use AsAction;

    private const array PRICE_FIELDS = ['merchant_installment_amount', 'merchant_cash_amount', 'compare_at_amount', 'cost_amount', 'delivery_fee_amount'];

    public function handle(User $actor, Product $product, ProductDetails $details, bool $confirmLargePriceChange = false): Product
    {
        Gate::forUser($actor)->authorize('update', $product);
        ProductGuard::validate($product->merchant, $details, $product);

        return DB::transaction(function () use ($actor, $product, $details, $confirmLargePriceChange): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            if (! $confirmLargePriceChange && $this->changesPriceALot($product, $details)) {
                throw new CatalogRefusal(CatalogRefusalReason::LargePriceChange);
            }

            $before = $product->only(self::PRICE_FIELDS);
            [$installment, $cash] = [$product->merchantInstallmentPrice(), $product->merchantCashPrice()];
            $product->fill($details->toAttributes());
            $product->category()->associate($details->category);
            $pricesChanged = $product->isDirty(self::PRICE_FIELDS);

            if ($product->isDirty(['merchant_installment_amount', 'merchant_cash_amount'])) {
                $product->rememberPreviousPrices($installment, $cash);
            }
            $product->lastEditedBy()->associate($actor);
            $product->forceFill(['last_edited_at' => now()])->save();

            RecordAuditEntry::run(new AuditRecord(
                event: $pricesChanged ? AuditEvent::ProductPricesChanged : AuditEvent::ProductUpdated,
                actor: $actor,
                organization: $product->merchant,
                subject: $product,
                before: $pricesChanged ? $before : [],
                after: $pricesChanged ? $product->only(self::PRICE_FIELDS) : ['name' => $product->name],
            ));

            return $product;
        });
    }

    private function changesPriceALot(Product $product, ProductDetails $details): bool
    {
        return ProductGuard::isLargeChange($product->merchantInstallmentPrice(), $details->merchantInstallmentPrice)
            || ProductGuard::isLargeChange($product->merchantCashPrice(), $details->merchantCashPrice);
    }
}
