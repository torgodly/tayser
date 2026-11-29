<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\AtBank;
use App\Support\LimitIncrease\LockedLimitIncrease;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A bank officer or manager rejects a request the bank holds (B-4.1 «رفض الطلب», B4-04), whatever
 * the amount: refusing needs no second approval. A request waiting for the manager is rejected
 * through DecideLimitIncreaseRecommendation instead.
 */
class RejectLimitIncrease
{
    use AsAction;

    public function handle(User $actor, LimitIncreaseRequest $request, LimitIncreaseRejectionReason $reason, ?string $note = null): LimitIncreaseRequest
    {
        Gate::forUser($actor)->authorize('decide', $request);

        return DB::transaction(fn (): LimitIncreaseRequest => CloseRejectedLimitIncrease::run(LockedLimitIncrease::in($request, AtBank::class), $actor, $reason, $note));
    }
}
