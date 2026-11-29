<?php

declare(strict_types=1);

namespace App\Support\LimitIncrease;

use App\Data\LimitIncrease\LimitIncreaseCounts;
use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\LimitIncreaseStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Counts a scoped set of requests by status in two grouped queries: open ones now, closed ones
 * since the given moment.
 */
final class LimitIncreaseTally
{
    /**
     * @param  Builder<LimitIncreaseRequest>  $scope
     */
    public static function count(Builder $scope, CarbonInterface $closedSince): LimitIncreaseCounts
    {
        return new LimitIncreaseCounts(
            self::byStatus((clone $scope)->whereIn('status', LimitIncreaseStatus::openValues())),
            self::byStatus((clone $scope)->whereNotIn('status', LimitIncreaseStatus::openValues())->where('closed_at', '>=', $closedSince)),
        );
    }

    /**
     * @param  Builder<LimitIncreaseRequest>  $query
     * @return array<string, int>
     */
    private static function byStatus(Builder $query): array
    {
        return $query->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();
    }
}
