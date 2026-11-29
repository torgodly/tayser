<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Data\LimitIncrease\LimitIncreaseCounts;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\Support\LimitIncrease\LimitIncreaseTally;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's KPI cards (MW-8.0): open requests (waiting for the customer, at the bank, of which
 * waiting for the manager) and those closed in the last 60 days (approved, rejected, ...), within
 * the actor's branch for branch-bound staff.
 */
class SummarizeMerchantLimitIncreaseRequests
{
    use AsAction;

    public const int CLOSED_WINDOW_DAYS = 60;

    public function handle(User $actor): LimitIncreaseCounts
    {
        Gate::forUser($actor)->authorize('viewStoreRequests', LimitIncreaseRequest::class);

        $scope = LimitIncreaseRequest::query()
            ->where('merchant_id', $actor->organization_id)
            ->when($actor->branch_id !== null, fn (Builder $query) => $query->where('branch_id', $actor->branch_id));

        return LimitIncreaseTally::count($scope, now()->subDays(self::CLOSED_WINDOW_DAYS));
    }
}
