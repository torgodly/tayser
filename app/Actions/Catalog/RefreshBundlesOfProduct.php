<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\BundleStatus;
use App\Enums\Catalog\CatalogNotice;
use App\Events\Catalog\ProductRestocked;
use App\Events\Catalog\ProductSoldOut;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\Product;
use App\Support\Catalog\BundleGuard;
use App\Support\Catalog\BundleLifecycle;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Keeps a product's bundles in step with it (MW-2.4 «توقفت تلقائياً»): an active bundle with an
 * item sold out, archived or hidden stops automatically, and an auto-stopped bundle resumes
 * once every item is back, unless the store already has three active. The store's product
 * team is notified either way. Runs on ProductSoldOut and ProductRestocked, and after
 * archive, publish, hide and unhide. Idempotent.
 */
class RefreshBundlesOfProduct
{
    use AsAction;

    public function handle(Product $product): int
    {
        return DB::transaction(function () use ($product): int {
            $merchant = Merchant::query()->lockForUpdate()->findOrFail($product->merchant_id);
            $bundles = $product->bundles()
                ->whereIn('status', [BundleStatus::Active, BundleStatus::AutoStopped])
                ->with(['products', 'merchant'])
                ->lockForUpdate()
                ->get();

            return $bundles->filter(fn (Bundle $bundle): bool => $this->refresh($merchant, $bundle))->count();
        });
    }

    public function asListener(ProductSoldOut|ProductRestocked $event): void
    {
        $this->handle($event->product);
    }

    private function refresh(Merchant $merchant, Bundle $bundle): bool
    {
        $available = BundleGuard::itemsAvailable($bundle);

        if ($bundle->isActive() && ! $available) {
            BundleLifecycle::transition($bundle, BundleStatus::AutoStopped, null);
            $this->notify($merchant, $bundle, CatalogNotice::BundleAutoStopped);

            return true;
        }

        if ($bundle->status !== BundleStatus::AutoStopped || ! $available) {
            return false;
        }

        try {
            BundleGuard::assertRoomForAnotherActive($merchant);
        } catch (CatalogRefusal) {
            return false; // three bundles are active: it stays stopped until the merchant makes room
        }

        BundleLifecycle::transition($bundle, BundleStatus::Active, null);
        $this->notify($merchant, $bundle, CatalogNotice::BundleResumed);

        return true;
    }

    private function notify(Merchant $merchant, Bundle $bundle, CatalogNotice $notice): void
    {
        NotifyMerchantProductTeam::run($merchant, $notice, ['bundle' => $bundle->public_id, 'name' => $bundle->name]);
    }
}
