<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Data\LimitIncrease\LimitIncreaseCounts;
use App\Enums\Identity\Portal;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\Support\LimitIncrease\LimitIncreaseTally;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank's KPI tabs (B-4.0): new requests, waiting for the manager, and approved (in full or in
 * part) or rejected this month, counted from the 1st in Tripoli time. Kept when the queue is empty.
 */
class SummarizeBankLimitIncreaseRequests
{
    use AsAction;

    public function handle(User $actor): LimitIncreaseCounts
    {
        Gate::forUser($actor)->authorize('viewBankQueue', LimitIncreaseRequest::class);

        $scope = LimitIncreaseRequest::query()
            ->whereNotNull('bank_deadline_at')
            ->when($actor->portal() === Portal::Bank, fn (Builder $query) => $query->where('bank_id', $actor->organization_id));

        return LimitIncreaseTally::count($scope, now('Africa/Tripoli')->startOfMonth()->utc());
    }
}
