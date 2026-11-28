<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use App\Data\Catalog\ProductDetails;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\StockMovementType;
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
 * updated (prices, plan months, description) and anything else is created as a draft; the
 * branch quantity of its variant is set. A row that breaks an invariant changes nothing.
 */
final class ProductImportWriter
{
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
        $product->fill([
            'merchant_installment_amount' => $details->merchantInstallmentPrice?->dirham(),
            'merchant_cash_amount' => $details->merchantCashPrice?->dirham(),
            'allowed_plan_months' => $details->allowedPlanMonths,
            'description' => $details->description ?? $product->description,
        ]);
        $product->lastEditedBy()->associate($import->uploadedBy);
        $product->forceFill(['last_edited_at' => now()])->save();

        return $product;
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
