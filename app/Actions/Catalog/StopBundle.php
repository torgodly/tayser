<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\BundleStatus;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Bundle;
use App\Models\User;
use App\Support\Catalog\BundleLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Stops a bundle (MW-2.4 «إيقاف الباقة»): it leaves the offers at once and open orders complete
 * at their price. An auto-stopped bundle stopped by hand no longer resumes on restock.
 */
class StopBundle
{
    use AsAction;

    public function handle(User $actor, Bundle $bundle): Bundle
    {
        Gate::forUser($actor)->authorize('update', $bundle);

        return DB::transaction(function () use ($actor, $bundle): Bundle {
            $bundle = Bundle::query()->lockForUpdate()->findOrFail($bundle->id);

            if ($bundle->status === BundleStatus::Stopped) {
                throw new CatalogRefusal(CatalogRefusalReason::BundleNotActive);
            }

            BundleLifecycle::transition($bundle, BundleStatus::Stopped, $actor);

            return $bundle;
        });
    }
}
