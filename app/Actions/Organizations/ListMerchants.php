<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\MerchantDirectory;
use App\Data\Organizations\MerchantListCriteria;
use App\Enums\Identity\MerchantRole;
use App\Enums\Organizations\MerchantStatus;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\Models\User;
use App\States\Organizations\Submitted;
use App\States\Transfers\BankConfirming;
use App\States\Transfers\TayserReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser's merchant list (A-3.0, A3-01): status, city and rate p of every store, its branch count,
 * owner and transfer account (masked), and whether an account change is pending, with the KPI strip.
 * Eager-loaded for a fixed number of queries per page.
 */
class ListMerchants
{
    use AsAction;

    public function handle(User $actor, MerchantListCriteria $criteria = new MerchantListCriteria): MerchantDirectory
    {
        Gate::forUser($actor)->authorize('viewAny', Merchant::class);
        $term = trim((string) $criteria->search);

        $page = Merchant::query()
            ->with(['activeTransferAccount.bank', 'users' => fn ($users) => $users->holdingStaffRole([MerchantRole::Owner])])
            ->withCount('branches')
            ->withExists(['accountChangeRequests as account_change_pending' => fn (Builder $query) => $query->whereIn('status', [TayserReview::$name, BankConfirming::$name])])
            ->when($criteria->status !== null, fn (Builder $query) => $query->where('status', $criteria->status))
            ->when($criteria->city !== null, fn (Builder $query) => $query->where('city', $criteria->city))
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->where('cr_number', strtoupper($term))
                ->orWhere('trade_name', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->orderBy('trade_name')
            ->orderBy('id')
            ->paginate($criteria->perPage);

        return new MerchantDirectory($page, ...$this->kpis());
    }

    /**
     * @return array{int, int, int, int, int|null}
     */
    private function kpis(): array
    {
        $row = Merchant::query()->toBase()
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as active_count', [MerchantStatus::Active->value])
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as pending_count', [MerchantStatus::PendingActivation->value])
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as suspended_count', [MerchantStatus::Suspended->value])
            ->selectRaw('sum(case when status = ? then rate_bps else 0 end) as active_rate_total', [MerchantStatus::Active->value])
            ->first();
        $active = (int) ($row->active_count ?? 0);

        return [
            $active,
            (int) ($row->pending_count ?? 0),
            (int) ($row->suspended_count ?? 0),
            MerchantApplication::query()->where('status', Submitted::$name)->count(),
            $active === 0 ? null : intdiv((int) $row->active_rate_total, $active),
        ];
    }
}
