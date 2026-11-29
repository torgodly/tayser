<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Orders\OrderEventType;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Branch;
use App\Models\Order;
use App\Models\PickupCode;
use App\Models\User;
use App\Support\Orders\OrderTimeline;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Checks a code staff entered (MW-1.4, GS6-03). With an order (the driver relays the code for a
 * known order), a wrong code counts against that order's code: 3 wrong attempts lock it for 15
 * minutes. With the code alone, an unknown code counts against the staff member instead (3 per
 * 15 minutes), so nobody can sweep the 10,000 codes. A code of another branch's order is refused
 * with that branch's name and counts nothing.
 */
final class PickupCodeCheck
{
    public static function isWellFormed(string $code): bool
    {
        return preg_match('/^\d{'.PickupCode::DIGITS.'}$/', $code) === 1;
    }

    /**
     * The unused code the entry points at: the order's own, or the store's code of that value.
     */
    public static function find(Branch $branch, string $code, ?Order $order): ?PickupCode
    {
        $query = PickupCode::query()->whereNull('used_at');

        return $order !== null
            ? $query->whereBelongsTo($order)->first()
            : $query->where('merchant_id', $branch->merchant_id)->where('code_hash', PickupCode::hashFor($branch->merchant_id, $code))->first();
    }

    /**
     * A staff member locked out by unknown codes enters nothing until the lock ends.
     */
    public static function ensureNotThrottled(User $actor): void
    {
        $key = self::throttleKey($actor);

        if (RateLimiter::tooManyAttempts($key, PickupCode::MAX_ATTEMPTS)) {
            throw self::locked(RateLimiter::availableIn($key));
        }
    }

    /**
     * An entry that matches no code at all: counted against the staff member.
     */
    public static function unknown(User $actor): FulfilmentRefusal
    {
        $key = self::throttleKey($actor);
        RateLimiter::hit($key, PickupCode::LOCK_MINUTES * 60);
        $left = RateLimiter::remaining($key, PickupCode::MAX_ATTEMPTS);

        return $left === 0
            ? self::locked(RateLimiter::availableIn($key))
            : new FulfilmentRefusal(FulfilmentRefusalReason::CodeInvalid, ['attempts' => $left]);
    }

    /**
     * Runs under the order and code row locks. Returns the refusal to throw once the transaction
     * has committed (so a counted attempt is kept), or null when the code is right.
     */
    public static function check(PickupCode $pickup, Order $order, Branch $branch, string $code, User $actor): ?FulfilmentRefusal
    {
        if ($order->branch_id !== $branch->id) {
            return new FulfilmentRefusal(FulfilmentRefusalReason::OtherBranch, ['branch' => $order->branch->name]);
        }

        if ($pickup->isLocked(now())) {
            return self::locked((int) now()->diffInSeconds($pickup->locked_until));
        }

        if ($pickup->matches($code)) {
            return null;
        }

        return self::countWrong($pickup, $order, $actor);
    }

    private static function countWrong(PickupCode $pickup, Order $order, User $actor): FulfilmentRefusal
    {
        $attempts = $pickup->locked_until !== null ? 1 : $pickup->attempts + 1;
        $locks = $attempts >= PickupCode::MAX_ATTEMPTS;
        $pickup->forceFill(['attempts' => $attempts, 'locked_until' => $locks ? now()->addMinutes(PickupCode::LOCK_MINUTES) : null])->save();

        if (! $locks) {
            return new FulfilmentRefusal(FulfilmentRefusalReason::CodeInvalid, ['attempts' => $pickup->attemptsLeft()]);
        }

        OrderTimeline::record($order, OrderEventType::PickupCodeLocked, $actor, ['until' => $pickup->locked_until?->toIso8601String()]);
        FulfilmentAudit::order(AuditEvent::PickupCodeLocked, $actor, $order, ['locked_until' => $pickup->locked_until?->toIso8601String()]);

        return self::locked(PickupCode::LOCK_MINUTES * 60);
    }

    private static function throttleKey(User $actor): string
    {
        return 'pickup-code:'.$actor->id;
    }

    private static function locked(int $seconds): FulfilmentRefusal
    {
        return new FulfilmentRefusal(FulfilmentRefusalReason::CodeLocked, ['minutes' => max(1, (int) ceil($seconds / 60))]);
    }
}
