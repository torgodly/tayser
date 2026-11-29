<?php

declare(strict_types=1);

namespace App\Support\LimitIncrease;

use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\LimitIncreaseStatus;

/**
 * Re-reads a limit-increase request under a row lock inside the caller's transaction and checks it
 * is still at an expected step, so a customer answer, a bank decision and a deadline job can never
 * both apply.
 */
final class LockedLimitIncrease
{
    /**
     * @param  class-string<LimitIncreaseStatus>  ...$states
     */
    public static function in(LimitIncreaseRequest $request, string ...$states): LimitIncreaseRequest
    {
        $locked = LimitIncreaseRequest::query()->with(['merchant', 'bank', 'customer.bank'])->lockForUpdate()->findOrFail($request->id);

        foreach ($states as $state) {
            if ($locked->status instanceof $state) {
                return $locked;
            }
        }

        throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::WrongStep);
    }
}
