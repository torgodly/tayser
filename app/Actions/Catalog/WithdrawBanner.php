<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\BannerStatus;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Banner;
use App\Models\User;
use App\Support\Catalog\BannerLifecycle;
use App\Support\Catalog\CatalogRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Takes a published banner down before its schedule ends; it can be published again.
 */
class WithdrawBanner
{
    use AsAction;

    public function handle(User $actor, Banner $banner, string $reason): Banner
    {
        Gate::forUser($actor)->authorize('update', $banner);
        Validator::make(['reason' => $reason], CatalogRules::reason())->validate();

        return DB::transaction(function () use ($actor, $banner, $reason): Banner {
            $banner = Banner::query()->lockForUpdate()->findOrFail($banner->id);

            if ($banner->status !== BannerStatus::Published) {
                throw new CatalogRefusal(CatalogRefusalReason::TransitionNotAllowed);
            }

            BannerLifecycle::transition($banner, BannerStatus::Withdrawn, $actor, $reason);

            return $banner;
        });
    }
}
