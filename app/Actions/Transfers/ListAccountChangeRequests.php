<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Data\Transfers\AccountChangeCriteria;
use App\Data\Transfers\AccountChangeQueue;
use App\Enums\Identity\Portal;
use App\Models\AccountChangeRequest;
use App\Models\User;
use App\States\Transfers\Active;
use App\States\Transfers\BankConfirming;
use App\States\Transfers\Rejected;
use App\States\Transfers\TayserReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The account-change queue (B-6.2 for a bank, A-3.3 for Tayser, MW-11.4 for the owner): each portal
 * sees its own requests, by default those waiting for it, oldest first, with the KPI counts.
 * Eager-loaded for a fixed number of queries per page; accounts are shown masked.
 */
class ListAccountChangeRequests
{
    use AsAction;

    public function handle(User $actor, AccountChangeCriteria $criteria = new AccountChangeCriteria): AccountChangeQueue
    {
        Gate::forUser($actor)->authorize('viewAny', AccountChangeRequest::class);
        $status = $criteria->status ?? match ($actor->portal()) {
            Portal::Bank => BankConfirming::$name,
            Portal::Admin => TayserReview::$name,
            Portal::Merchant => null,
        };

        $page = $this->scoped($actor)
            ->with(['merchant', 'account', 'previousAccount', 'bank', 'requestedBy'])
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate($criteria->perPage);

        return new AccountChangeQueue($page, ...$this->counts($actor));
    }

    /**
     * @return Builder<AccountChangeRequest>
     */
    private function scoped(User $actor): Builder
    {
        return AccountChangeRequest::query()->when(
            $actor->portal() !== Portal::Admin,
            fn (Builder $query) => $query->where($actor->portal() === Portal::Bank ? 'bank_id' : 'merchant_id', $actor->organization_id),
        );
    }

    /**
     * @return array{int, int, int, int}
     */
    private function counts(User $actor): array
    {
        $monthStart = now('Africa/Tripoli')->startOfMonth()->utc();
        $row = $this->scoped($actor)->toBase()
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as at_bank', [BankConfirming::$name])
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as at_tayser', [TayserReview::$name])
            ->selectRaw('sum(case when status = ? and decided_at >= ? then 1 else 0 end) as confirmed', [Active::$name, $monthStart])
            ->selectRaw('sum(case when status = ? and decided_at >= ? then 1 else 0 end) as rejected', [Rejected::$name, $monthStart])
            ->first();

        return [(int) ($row->at_bank ?? 0), (int) ($row->at_tayser ?? 0), (int) ($row->confirmed ?? 0), (int) ($row->rejected ?? 0)];
    }
}
