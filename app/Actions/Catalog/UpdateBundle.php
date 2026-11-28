<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Catalog\BundleDetails;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Bundle;
use App\Models\Product;
use App\Models\User;
use App\Support\Catalog\BundleGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Edits a bundle (MW-2.4 «تعديل باقة»); a new price applies to new orders only, open orders keep
 * their snapshot. An active bundle must keep every item on sale and in stock.
 */
class UpdateBundle
{
    use AsAction;

    public function handle(User $actor, Bundle $bundle, BundleDetails $details): Bundle
    {
        Gate::forUser($actor)->authorize('update', $bundle);
        BundleGuard::validate($bundle->merchant, $details);

        return DB::transaction(function () use ($actor, $bundle, $details): Bundle {
            $bundle = Bundle::query()->lockForUpdate()->findOrFail($bundle->id);
            $before = [...$bundle->only(['name', 'merchant_installment_amount', 'merchant_cash_amount']), 'plan_months' => $bundle->plan_months->map->value->all()];

            $bundle->fill($details->toAttributes());
            $bundle->lastEditedBy()->associate($actor)->save();
            $bundle->products()->sync(array_map(fn (Product $product): int => $product->id, $details->products));
            $bundle->load('products');

            if ($bundle->isActive() && ! BundleGuard::itemsAvailable($bundle)) {
                throw new CatalogRefusal(CatalogRefusalReason::BundleItemSoldOut);
            }

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::BundleSaved,
                actor: $actor,
                organization: $bundle->merchant,
                subject: $bundle,
                before: $before,
                after: [...$details->toAttributes(), 'products' => $bundle->products->pluck('public_id')->all()],
            ));

            return $bundle;
        });
    }
}
