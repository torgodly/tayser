<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogNotice;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\ProductReportStatus;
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
 * Tayser hides a (usually reported) product with a reason (A-6.1 «إخفاء المنتج وإبلاغ المحل»,
 * GS1-07): selling stops and customers never see it, open orders complete, the product's open
 * reports are closed as hidden and the store's product team is notified. Single confirmation,
 * no second approval (admin-web.md §1.2).
 */
class HideProduct
{
    use AsAction;

    public function handle(User $actor, Product $product, string $reason): Product
    {
        Gate::forUser($actor)->authorize('moderate', $product);
        Validator::make(['reason' => $reason], CatalogRules::reason())->validate();

        return DB::transaction(function () use ($actor, $product, $reason): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($product->isHiddenByTayser()) {
                throw new CatalogRefusal(CatalogRefusalReason::AlreadyHidden);
            }

            $product->forceFill(['hidden_by_tayser_at' => now(), 'hidden_reason' => $reason]);
            $product->hiddenBy()->associate($actor)->save();

            $closed = $product->reports()->open()->update([
                'status' => ProductReportStatus::Hidden, 'resolved_by_id' => $actor->id, 'resolved_at' => now(),
            ]);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ProductHidden,
                actor: $actor,
                organization: $actor->organization,
                subject: $product,
                reason: $reason,
                after: ['hidden' => true, 'closed_reports' => $closed],
            ));

            RefreshBundlesOfProduct::run($product);
            NotifyMerchantProductTeam::run($product->merchant, CatalogNotice::ProductHidden, [
                'product' => $product->public_id, 'name' => $product->name, 'reason' => $reason,
            ]);

            return $product;
        });
    }
}
