<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Catalog\VariantDetails;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Adds a variant to a product, or edits one of its variants (MW-2.1 «الخيارات والمخزون»):
 * its options, SKU and merchant price overrides. A changed price of an existing variant is
 * remembered on the product (the «تم تحديث السعر» badge) with the variant's previous prices.
 */
class SaveProductVariant
{
    use AsAction;

    public function handle(User $actor, Product $product, VariantDetails $details, ?ProductVariant $variant = null): ProductVariant
    {
        Gate::forUser($actor)->authorize('update', $product);

        if ($variant !== null && $variant->product_id !== $product->id) {
            throw (new ModelNotFoundException)->setModel(ProductVariant::class, [$variant->id]);
        }

        Validator::make(['options' => $details->options, 'sku' => $details->sku], [
            'options' => ['array', 'max:5'],
            'options.*' => ['required', 'string', 'max:60'],
            'sku' => ['nullable', 'string', 'max:64', 'unique:product_variants,sku,'.($variant->id ?? 'NULL').',id,product_id,'.$product->id],
        ])->validate();

        return DB::transaction(function () use ($actor, $product, $details, $variant): ProductVariant {
            $variant ??= $product->variants()->make();
            $before = $variant->exists ? $variant->only(['options', 'merchant_installment_amount', 'merchant_cash_amount']) : [];
            $this->save($product, $variant->setRelation('product', $product), $details);
            $product->lastEditedBy()->associate($actor);
            $product->forceFill(['last_edited_at' => now()])->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ProductUpdated,
                actor: $actor,
                organization: $product->merchant,
                subject: $variant,
                before: $before,
                after: $variant->only(['options', 'merchant_installment_amount', 'merchant_cash_amount']),
            ));

            return $variant;
        });
    }

    /**
     * Saves the variant; a changed price of an existing one is remembered on the product.
     */
    private function save(Product $product, ProductVariant $variant, VariantDetails $details): void
    {
        $previous = $variant->exists ? [$variant->merchantInstallmentPrice(), $variant->merchantCashPrice()] : null;
        $variant->fill($details->toAttributes());

        if ($previous !== null && $variant->isDirty(['merchant_installment_amount', 'merchant_cash_amount'])) {
            $product->rememberPreviousPrices(...$previous);
        }

        $variant->save();
    }
}
