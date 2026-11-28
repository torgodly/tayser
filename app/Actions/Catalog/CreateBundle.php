<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Catalog\BundleDetails;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Governance\AuditEvent;
use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Support\Catalog\BundleGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates a bundle of 2–5 of the store's products with its own prices and plans (MW-2.4
 * «باقة جديدة»), active right away unless asked otherwise. A fourth active bundle is refused:
 * the merchant stops one first.
 */
class CreateBundle
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, BundleDetails $details, bool $activate = true): Bundle
    {
        Gate::forUser($actor)->authorize('create', [Bundle::class, $merchant]);
        BundleGuard::validate($merchant, $details);

        return DB::transaction(function () use ($actor, $merchant, $details, $activate): Bundle {
            $merchant = Merchant::query()->lockForUpdate()->findOrFail($merchant->id);

            $bundle = new Bundle([...$details->toAttributes(), 'status' => BundleStatus::Stopped]);
            $bundle->merchant()->associate($merchant);
            $bundle->lastEditedBy()->associate($actor)->save();
            $bundle->products()->attach(array_map(fn (Product $product): int => $product->id, $details->products));
            $bundle->load('products');

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::BundleSaved,
                actor: $actor,
                organization: $merchant,
                subject: $bundle,
                after: [...$details->toAttributes(), 'products' => $bundle->products->pluck('public_id')->all()],
            ));

            return $activate ? ActivateBundle::run($actor, $bundle) : $bundle;
        });
    }
}
