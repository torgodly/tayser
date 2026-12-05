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
use App\Settings\OperationsSettings;
use App\Support\Orders\OrderTimeline;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Checks a code staff entered (MW-1.4, GS6-03). With an order (the driver relays the code for a
 * known order), a wrong code counts against that order's code: 3 wrong attempts lock it for 15
 * minutes. With the code alone, an unknown code counts against the staff member instead (3 per
 * 15 minutes), so nobody can sweep the 10,000 codes. Wave 3 L3 tightened this: a code of another
 * branch's order, or of an order not ready for handover, also counts against the staff member
 * (they confirm a code exists); unknown codes entered alone also count against the store (10 per
 * 15 minutes across its staff, so several accounts cannot share a sweep); and another branch is
 * named only on the staff member's first suspicious entry in the window.
 */
final class PickupCodeCheck
{
    public const int STORE_MAX_UNKNOWN = 10;

    /**
     * Whether an entry could be a code of any allowed length (4 to 8 digits), not only the current
     * one, so codes issued before the length setting changed are still found.
     */
    public static function isWellFormed(string $code): bool
    {
        return preg_match('/^\d{'.OperationsSettings::PICKUP_CODE_MIN_LENGTH.','.OperationsSettings::PICKUP_CODE_MAX_LENGTH.'}$/', $code) === 1;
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
     * A staff member locked out by suspicious entries enters nothing until the lock ends; while the
     * store's limit is reached, nobody there enters a code alone (with an order still works).
     */
    public static function ensureNotThrottled(User $actor, Branch $branch, bool $codeAlone): void
    {
        $key = self::throttleKey($actor);

        if (RateLimiter::tooManyAttempts($key, PickupCode::MAX_ATTEMPTS)) {
            throw self::locked(RateLimiter::availableIn($key));
        }

        $store = self::storeKey($branch);

        if ($codeAlone && RateLimiter::tooManyAttempts($store, self::STORE_MAX_UNKNOWN)) {
            throw self::locked(RateLimiter::availableIn($store));
        }
    }

    /**
     * An entry that matches no code at all: counted against the staff member, and against the
     * store when the code was entered alone.
     */
    public static function unknown(User $actor, Branch $branch, bool $codeAlone): FulfilmentRefusal
    {
        if ($codeAlone) {
            RateLimiter::hit(self::storeKey($branch), PickupCode::LOCK_MINUTES * 60);
        }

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
            return self::otherBranch($order, $actor);
        }

        if ($pickup->isLocked(now())) {
            return self::locked((int) now()->diffInSeconds($pickup->locked_until), $order->reference);
        }

        if ($pickup->matches($code)) {
            return null;
        }

        return self::countWrong($pickup, $order, $actor);
    }

    /**
     * A code that exists but cannot be handed over here: counted against the staff member, who
     * learned that the code is real. On their first suspicious entry in the window the order is
     * named with its status, for «تعذّر التسليم» (MW-1.4 4113:20896); unnamed once entries look
     * like a sweep.
     */
    public static function notHandoverable(User $actor, ?Order $order = null): FulfilmentRefusal
    {
        $key = self::throttleKey($actor);
        $firstHit = RateLimiter::attempts($key) === 0;
        RateLimiter::hit($key, PickupCode::LOCK_MINUTES * 60);

        return new FulfilmentRefusal(FulfilmentRefusalReason::NotHandoverable, $firstHit && $order !== null
            ? ['status' => $order->status->label(), ...self::orderDetails($order)]
            : []);
    }

    /**
     * Another branch's code: named on the staff member's first suspicious entry in the window (a
     * customer at the wrong branch), unnamed once their entries look like a sweep (GS6-03, L3).
     */
    private static function otherBranch(Order $order, User $actor): FulfilmentRefusal
    {
        $key = self::throttleKey($actor);
        $firstHit = RateLimiter::attempts($key) === 0;
        RateLimiter::hit($key, PickupCode::LOCK_MINUTES * 60);

        return $firstHit
            ? new FulfilmentRefusal(FulfilmentRefusalReason::OtherBranch, ['branch' => $order->branch->name, ...self::orderDetails($order)])
            : new FulfilmentRefusal(FulfilmentRefusalReason::OtherBranchUnnamed);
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

        return self::locked(PickupCode::LOCK_MINUTES * 60, $order->reference);
    }

    private static function throttleKey(User $actor): string
    {
        return 'pickup-code:'.$actor->id;
    }

    private static function storeKey(Branch $branch): string
    {
        return 'pickup-code-store:'.$branch->merchant_id;
    }

    /**
     * A handover proven by the customer's code clears the staff member's suspicious-entry count: the wrong entries
     * before it were typos at the counter, and the 3-per-order lock still guards the order itself (MW-1.4).
     */
    public static function cleared(User $actor): void
    {
        RateLimiter::clear(self::throttleKey($actor));
    }

    /**
     * The order's code: named (its reference and first product) on the staff member's first suspicious entry in the
     * window, like its branch, so the window can offer to transfer it (MW-1.4 4113:20696).
     *
     * @return array<string, string>
     */
    private static function orderDetails(Order $order): array
    {
        return array_filter([
            'reference' => $order->reference,
            'product' => $order->items()->orderBy('id')->value('name'),
        ], fn (mixed $value): bool => is_string($value) && $value !== '');
    }

    private static function locked(int $seconds, ?string $reference = null): FulfilmentRefusal
    {
        return new FulfilmentRefusal(FulfilmentRefusalReason::CodeLocked, array_filter([
            'minutes' => max(1, (int) ceil($seconds / 60)),
            'reference' => $reference,
        ], fn (int|string|null $value): bool => $value !== null));
    }
}
