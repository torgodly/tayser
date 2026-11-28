<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Catalog\ProductDetails;
use App\Data\Catalog\VariantDetails;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Support\Catalog\ProductGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Adds a product to a store as a draft (MW-2.2), with its variants (one plain variant when none
 * is given). Publishing is a separate step after the pre-publish review; a store that is not
 * active yet can prepare products, which customers see after activation.
 */
class CreateProduct
{
    use AsAction;

    /**
     * @param  list<VariantDetails>  $variants
     */
    public function handle(User $actor, Merchant $merchant, ProductDetails $details, array $variants = []): Product
    {
        Gate::forUser($actor)->authorize('create', [Product::class, $merchant]);
        ProductGuard::validate($merchant, $details);

        return DB::transaction(function () use ($actor, $merchant, $details, $variants): Product {
            $product = new Product($details->toAttributes());
            $product->merchant()->associate($merchant);
            $product->category()->associate($details->category);
            $product->lastEditedBy()->associate($actor);
            $product->forceFill(['last_edited_at' => now()])->save();

            foreach ($variants === [] ? [new VariantDetails([])] : $variants as $position => $variant) {
                $product->variants()->create([...$variant->toAttributes(), 'position' => $position]);
            }

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ProductCreated,
                actor: $actor,
                organization: $merchant,
                subject: $product,
                after: ['name' => $product->name, 'category' => $details->category->public_id],
            ));

            return $product;
        });
    }
}
