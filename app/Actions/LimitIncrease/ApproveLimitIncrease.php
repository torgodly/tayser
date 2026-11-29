<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\AtBank;
use App\Support\LimitIncrease\LimitIncreaseMath;
use App\Support\LimitIncrease\LockedLimitIncrease;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A bank officer approves a request in full or in part within their authority (B4-01, GS4-05):
 * the customer's resulting deduction ratio must stay at or below the bank's officer ratio (50% by
 * default). Above it nobody approves alone, the manager included: the officer recommends and a
 * second person decides (RecommendLimitIncrease, B-4.2).
 */
class ApproveLimitIncrease
{
    use AsAction;

    public function handle(User $actor, LimitIncreaseRequest $request, Lyd $increase): LimitIncreaseRequest
    {
        Gate::forUser($actor)->authorize('decide', $request);

        return DB::transaction(function () use ($actor, $request, $increase): LimitIncreaseRequest {
            $locked = LockedLimitIncrease::in($request, AtBank::class);

            if (LimitIncreaseMath::ratioAfterBps($locked->customer, $increase) > $locked->bank->officer_limit_ratio_bps) {
                throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::AboveOfficerAuthority);
            }

            return ApplyLimitIncrease::run($locked, $actor, $increase);
        });
    }
}
