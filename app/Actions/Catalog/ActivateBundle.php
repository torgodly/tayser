<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\BundleStatus;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Catalog\BundleGuard;
use App\Support\Catalog\BundleLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Turns a stopped bundle on (MW-2.4 active toggle). At most three active bundles per store,
 * counted under the store's row lock so two activations cannot both pass; every item must be
 * on sale and in stock.
 */
class ActivateBundle
{
    use AsAction;

    public function handle(User $actor, Bundle $bundle): Bundle
    {
        Gate::forUser($actor)->authorize('update', $bundle);

        return DB::transaction(function () use ($actor, $bundle): Bundle {
            $merchant = Merchant::query()->lockForUpdate()->findOrFail($bundle->merchant_id);
            $bundle = Bundle::query()->with('products')->lockForUpdate()->findOrFail($bundle->id);

            if ($bundle->isActive()) {
                return $bundle;
            }

            BundleGuard::assertRoomForAnotherActive($merchant);

            if (! BundleGuard::itemsAvailable($bundle)) {
                throw new CatalogRefusal(CatalogRefusalReason::BundleItemSoldOut);
            }

            BundleLifecycle::transition($bundle, BundleStatus::Active, $actor);

            return $bundle;
        });
    }
}
