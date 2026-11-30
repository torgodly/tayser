<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's bundles side panel (MW-2.4): every bundle with its status and products, active
 * ones first.
 */
class ListMerchantBundles
{
    use AsAction;

    /**
     * @return Collection<int, Bundle>
     */
    public function handle(User $actor, Merchant $merchant): Collection
    {
        Gate::forUser($actor)->authorize('viewAny', [Bundle::class, $merchant]);

        return $merchant->bundles()
            ->with(['products', 'lastEditedBy'])
            ->orderByRaw("case status when 'active' then 0 when 'auto_stopped' then 1 else 2 end")
            ->latest('updated_at')
            ->orderByDesc('id')
            ->get();
    }
}
