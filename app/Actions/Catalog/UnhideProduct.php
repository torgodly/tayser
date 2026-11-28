<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogNotice;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Product;
use App\Models\User;
use App\Support\Catalog\CatalogRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser lifts its hide of a product, e.g. after the store corrected the reported price
 * (A-6.1 confirm: «المحل يقدر يعدّل السعر ويطلب إعادة النشر»). The store is notified.
 */
class UnhideProduct
{
    use AsAction;

    public function handle(User $actor, Product $product, string $reason): Product
    {
        Gate::forUser($actor)->authorize('moderate', $product);
        Validator::make(['reason' => $reason], CatalogRules::reason())->validate();

        return DB::transaction(function () use ($actor, $product, $reason): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            if (! $product->isHiddenByTayser()) {
                throw new CatalogRefusal(CatalogRefusalReason::NotHidden);
            }

            $before = ['hidden_reason' => $product->hidden_reason];
            $product->forceFill(['hidden_by_tayser_at' => null, 'hidden_reason' => null]);
            $product->hiddenBy()->dissociate()->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ProductUnhidden,
                actor: $actor,
                organization: $actor->organization,
                subject: $product,
                reason: $reason,
                before: $before,
                after: ['hidden' => false],
            ));

            RefreshBundlesOfProduct::run($product);
            NotifyMerchantProductTeam::run($product->merchant, CatalogNotice::ProductUnhidden, [
                'product' => $product->public_id, 'name' => $product->name, 'reason' => $reason,
            ]);

            return $product;
        });
    }
}
