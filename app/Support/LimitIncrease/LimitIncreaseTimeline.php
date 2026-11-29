<?php

declare(strict_types=1);

namespace App\Support\LimitIncrease;

use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\AwaitingCustomer;
use App\States\LimitIncrease\CustomerRejected;
use App\States\LimitIncrease\Expired;
use App\States\LimitIncrease\Withdrawn;
use Carbon\CarbonInterface;

/**
 * The steps of a request as both portals draw them (MW-8.2 details, B-4.1 «طلب الرفع ← موافقة
 * الزبون ← مراجعة الموظف ← تطبيق الحد الجديد»), from the request's own timestamps: each step is
 * done (with its time), current, upcoming or skipped. A manager step appears only when an officer
 * recommended, and only on the bank's side: the store's timeline shows the bank's work as one
 * generic step (the officer's recommendation is internal to the bank). Labels are translated keys
 * under `limit_increase.timeline`.
 */
final class LimitIncreaseTimeline
{
    /**
     * @return list<array{step: string, state: string, at: string|null}>
     */
    public static function for(LimitIncreaseRequest $request, bool $showsBankSteps = true): array
    {
        $steps = [self::step('requested', $request->created_at), self::customerStep($request)];

        if ($showsBankSteps && $request->recommended_at !== null) {
            $steps[] = self::step('recommended', $request->recommended_at);
        }

        $steps[] = self::step(self::finalStep($request), $request->closed_at);

        return self::markCurrent($steps, $request->closed_at !== null);
    }

    /**
     * @return array{step: string, state: string, at: string|null}
     */
    private static function customerStep(LimitIncreaseRequest $request): array
    {
        $key = match (true) {
            $request->status instanceof CustomerRejected => 'customer_declined',
            $request->reachedBank() => 'customer_consented',
            default => 'customer_consent',
        };

        return self::step($key, $request->customer_responded_at);
    }

    private static function finalStep(LimitIncreaseRequest $request): string
    {
        return match (true) {
            $request->status instanceof Withdrawn => 'withdrawn',
            $request->status instanceof Expired => 'expired',
            $request->status instanceof CustomerRejected => 'closed',
            $request->status->isApproved() => 'limit_applied',
            $request->status instanceof AwaitingCustomer, $request->status->isAtBank() => 'bank_decision',
            default => 'bank_rejected',
        };
    }

    /**
     * @return array{step: string, state: string, at: string|null}
     */
    private static function step(string $key, ?CarbonInterface $at): array
    {
        return ['step' => $key, 'state' => $at === null ? 'upcoming' : 'done', 'at' => $at?->toIso8601String()];
    }

    /**
     * The first step not done yet is the current one; once the request is closed, steps it never
     * reached are skipped.
     *
     * @param  list<array{step: string, state: string, at: string|null}>  $steps
     * @return list<array{step: string, state: string, at: string|null}>
     */
    private static function markCurrent(array $steps, bool $closed): array
    {
        foreach ($steps as $index => $step) {
            if ($step['state'] === 'upcoming' && $closed) {
                $steps[$index]['state'] = 'skipped';
            } elseif ($step['state'] === 'upcoming') {
                $steps[$index]['state'] = 'current';

                break;
            }
        }

        return $steps;
    }
}
