<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Product;
use App\Models\User;
use App\States\Catalog\ProductStatus\Archived;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Archives a product instead of deleting it (MW-2.1 «أرشفة المنتج»): it leaves the store at
 * once, open orders complete at their price, bundles containing it stop, and it can be
 * restored with PublishProduct.
 */
class ArchiveProduct
{
    use AsAction;

    public function handle(User $actor, Product $product): Product
    {
        Gate::forUser($actor)->authorize('update', $product);

        if (! $product->status->canTransitionTo(Archived::class)) {
            throw new CatalogRefusal(CatalogRefusalReason::TransitionNotAllowed);
        }

        return DB::transaction(function () use ($actor, $product): Product {
            $before = $product->status->getValue();
            $product->forceFill(['archived_at' => now(), 'last_edited_at' => now()]);
            $product->lastEditedBy()->associate($actor);
            $product->status->transitionTo(Archived::class);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ProductArchived,
                actor: $actor,
                organization: $product->merchant,
                subject: $product,
                before: ['status' => $before],
                after: ['status' => Archived::$name],
            ));

            RefreshBundlesOfProduct::run($product);

            return $product;
        });
    }
}
