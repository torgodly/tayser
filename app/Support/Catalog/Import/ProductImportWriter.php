<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Catalog\ProductDetails;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\StockMovementType;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\ProductImport;
use App\Models\ProductVariant;
use App\Support\Catalog\ProductGuard;
use App\Support\Catalog\StockLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Applies one valid import row inside its own savepoint: a product of that name in the store is
 * updated (prices, plan months, description, brand, warranty) and anything else is created as a draft; the
 * branch quantity of its variant is set. A row that breaks an invariant changes nothing. A price
 * change above 30% needs the upload's confirmation, and price changes are audited (QA M7).
 */
final class ProductImportWriter
{
    private const array PRICE_FIELDS = ['merchant_installment_amount', 'merchant_cash_amount'];

    /** @return bool true when the row created a product, false when it updated one */
    public static function apply(ProductImport $import, ProductImportRow $row): bool
    {
        $details = $row->details ?? throw new LogicException('Only valid rows are applied.');

        return DB::transaction(function () use ($import, $row, $details): bool {
            $product = $import->merchant->products()->where('name', $details->name)->with('variants')->first();
            ProductGuard::validate($import->merchant, $details, $product);

            $created = $product === null;
            $product = $created ? self::create($import, $details) : self::update($import, $product, $details);
            $variant = self::variantFor($product, $details->sku);

            StockLedger::move($variant, $import->branch, StockMovementType::Adjust, $row->quantity, "import:{$import->public_id}:{$row->number}", function (BranchStock $stock) use ($row): int {
                if ($row->quantity < $stock->reserved) {
                    throw new CatalogRefusal(CatalogRefusalReason::QuantityBelowReserved, ['reserved' => $stock->reserved]);
                }

                $before = $stock->available();
                $stock->quantity = $row->quantity;

                return $stock->available() - $before;
            }, $import->uploadedBy);

            return $created;
        });
    }

    /**
     * The messages of a refused row, for the errors table and file.
     *
     * @return list<string>
     */
    public static function messagesOf(CatalogRefusal|ValidationException $refusal): array
    {
        return $refusal instanceof ValidationException ? array_values($refusal->validator->errors()->all()) : [$refusal->userMessage()];
    }

    private static function create(ProductImport $import, ProductDetails $details): Product
    {
        $product = new Product($details->toAttributes());
        $product->merchant()->associate($import->merchant);
        $product->category()->associate($details->category);
        $product->lastEditedBy()->associate($import->uploadedBy);
        $product->forceFill(['last_edited_at' => now()])->save();
        $product->variants()->create(['options' => [], 'position' => 0]);

        return $product->load('variants');
    }

    private static function update(ProductImport $import, Product $product, ProductDetails $details): Product
    {
        self::guardLargeChange($import, $product, $details);
        $before = $product->only(self::PRICE_FIELDS);
        [$installment, $cash] = [$product->merchantInstallmentPrice(), $product->merchantCashPrice()];
        $product->fill([
            'merchant_installment_amount' => $details->merchantInstallmentPrice?->dirham(),
            'merchant_cash_amount' => $details->merchantCashPrice?->dirham(),
            'allowed_plan_months' => $details->allowedPlanMonths,
            'description' => $details->description ?? $product->description,
            'brand' => $details->brand ?? $product->brand,
            'warranty_months' => $details->warrantyMonths ?? $product->warranty_months,
        ]);
        $product->lastEditedBy()->associate($import->uploadedBy);
        $pricesChanged = $product->isDirty(self::PRICE_FIELDS);

        if ($pricesChanged) {
            $product->rememberPreviousPrices($installment, $cash);
        }

        $product->forceFill(['last_edited_at' => now()])->save();

        if ($pricesChanged) {
            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ProductPricesChanged,
                actor: $import->uploadedBy,
                organization: $import->merchant,
                subject: $product,
                before: $before,
                after: $product->only(self::PRICE_FIELDS),
                reason: "import:{$import->public_id}",
            ));
        }

        return $product;
    }

    /**
     * Like a manual edit, a price moving more than 30% needs the merchant's confirmation, given
     * once for the whole file when uploading; without it the row is refused with its prices.
     */
    private static function guardLargeChange(ProductImport $import, Product $product, ProductDetails $details): void
    {
        if ($import->confirm_large_price_changes) {
            return;
        }

        foreach ([[$product->merchantInstallmentPrice(), $details->merchantInstallmentPrice], [$product->merchantCashPrice(), $details->merchantCashPrice]] as [$old, $new]) {
            if (ProductGuard::isLargeChange($old, $new)) {
                throw ValidationException::withMessages(['price' => __('catalog.import.large_price_change', ['old' => $old?->format(), 'new' => $new?->format()])]);
            }
        }
    }

    private static function variantFor(Product $product, ?string $sku): ProductVariant
    {
        if ($product->variants->count() === 1) {
            return $product->variants->firstOrFail();
        }

        return $product->variants->firstWhere('sku', $sku)
            ?? throw ValidationException::withMessages(['sku' => __('catalog.import.variant_sku_required')]);
    }
}
