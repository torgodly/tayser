<?php

declare(strict_types=1);

namespace App\Support\LimitIncrease;

use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\LimitIncreaseStatus;

/**
 * Re-reads a limit-increase request under a row lock inside the caller's transaction and checks it
 * is still at an expected step and within that step's deadline, so a customer answer, a bank
 * decision and a deadline job can never both apply. The expiry job and every decision share
 * `deadlinePassed()`: at the deadline itself the request is the job's (ADR 0006, Limit increases
 * §7). Lock order: a pending approval request of the request first, then the request, then the
 * customer (ApplyLimitIncrease).
 */
final class LockedLimitIncrease
{
    /**
     * @param  class-string<LimitIncreaseStatus>  ...$states
     */
    public static function in(LimitIncreaseRequest $request, string ...$states): LimitIncreaseRequest
    {
        $locked = self::lock($request);

        foreach ($states as $state) {
            if ($locked->status instanceof $state) {
                return self::deadlinePassed($locked) ? throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::DeadlinePassed) : $locked;
            }
        }

        throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::WrongStep);
    }

    /**
     * The request locked, whatever its step, for callers that decide themselves what applies.
     */
    public static function lock(LimitIncreaseRequest $request): LimitIncreaseRequest
    {
        return LimitIncreaseRequest::query()->with(['merchant', 'bank', 'customer.bank'])->lockForUpdate()->findOrFail($request->id);
    }

    /**
     * Whether the current step's deadline (the customer's, or the bank's shared by officer and
     * manager) has been reached.
     */
    public static function deadlinePassed(LimitIncreaseRequest $request): bool
    {
        $deadline = $request->currentDeadline();

        return $deadline !== null && ! $deadline->isFuture();
    }
}
