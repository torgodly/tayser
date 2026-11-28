<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Data\Identity\StaffCredentials;
use App\Enums\Identity\Portal;
use App\Exceptions\Identity\AccountLocked;
use App\Exceptions\Identity\AccountUnavailable;
use App\Exceptions\Identity\InvalidCredentials;
use App\Exceptions\Identity\WrongPortal;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Support\Phone\LibyanPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Checks a staff member's phone and password for one portal (ADR 0003 §5, ADR 0005 §2).
 * From an unknown browser, 5 failures lock the account for 15 minutes. From a trusted browser
 * the account lock does not apply (so nobody can lock the owner out of their own device); that
 * browser's own failures revoke its trust instead. Unknown numbers get the same answers and
 * the same password-hashing cost, so the form never reveals which numbers are registered.
 */
class AuthenticateStaff
{
    use AsAction;

    private static ?string $dummyHash = null;

    public function handle(Portal $portal, string $phone, string $password, ?string $deviceToken = null): StaffCredentials
    {
        $number = LibyanPhone::parse($phone);
        $user = $number === null ? null : User::query()->where('phone', $number->formatE164())->first();

        if ($user === null) {
            Hash::check($password, self::dummyHash());

            $this->refuseUnknown($phone);
        }

        $device = RecognizeDevice::run($user, $deviceToken);
        $device === null ? $this->verifyPassword($user, $password) : $this->verifyOnTrustedDevice($user, $device, $password);
        $user->refresh();

        if (! $user->isActive()) {
            throw new AccountUnavailable;
        }

        if ($user->portal() !== $portal) {
            throw new WrongPortal;
        }

        return new StaffCredentials($user, $device);
    }

    /**
     * A bcrypt hash of a random secret, made once with the configured cost, so a missing account
     * or a not-yet-set password takes as long to refuse as a wrong one.
     */
    private static function dummyHash(): string
    {
        return self::$dummyHash ??= Hash::make(Str::random(40));
    }

    private function passwordMatches(User $user, string $password): bool
    {
        return Hash::check($password, $user->password ?? self::dummyHash()) && $user->password !== null;
    }

    /**
     * Counts failures on the user row under a lock; the count is committed before refusing.
     */
    private function verifyPassword(User $user, string $password): void
    {
        $outcome = DB::transaction(function () use ($user, $password): string {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($locked->isLocked(now())) {
                return 'locked';
            }

            if ($this->passwordMatches($locked, $password)) {
                $locked->forceFill(['failed_sign_in_attempts' => 0, 'locked_until' => null])->save();

                return 'ok';
            }

            return RecordSignInFailure::run($locked) ? 'locked_now' : 'failed';
        });

        $user->refresh();

        match ($outcome) {
            'ok' => null,
            'locked' => throw new AccountLocked(max(1, (int) ceil(now()->diffInSeconds($user->locked_until, false) / 60))),
            'locked_now' => throw new AccountLocked(RecordSignInFailure::LOCK_MINUTES),
            default => throw new InvalidCredentials(RecordSignInFailure::MAX_FAILURES - $user->failed_sign_in_attempts),
        };
    }

    /**
     * A trusted browser bypasses the account lock. Its own 5th failure revokes its trust, and that
     * attempt (like every later one) then counts against the account as from any unknown browser.
     */
    private function verifyOnTrustedDevice(User $user, TrustedDevice $device, string $password): void
    {
        $remaining = DB::transaction(function () use ($user, $device, $password): int {
            $locked = TrustedDevice::query()->lockForUpdate()->findOrFail($device->id);

            if ($this->passwordMatches($user, $password)) {
                $locked->forceFill(['failed_sign_in_attempts' => 0])->save();

                return TrustedDevice::MAX_FAILURES;
            }

            $failures = $locked->failed_sign_in_attempts + 1;
            $failures < TrustedDevice::MAX_FAILURES
                ? $locked->forceFill(['failed_sign_in_attempts' => $failures])->save()
                : RevokeTrustedDevice::run($locked);

            return TrustedDevice::MAX_FAILURES - $failures;
        });

        match (true) {
            $remaining === TrustedDevice::MAX_FAILURES => null,
            $remaining > 0 => throw new InvalidCredentials($remaining),
            default => $this->verifyPassword($user, $password),
        };
    }

    /**
     * Mirrors the lockout for numbers with no account, counted in the cache under the same
     * normalized key as the per-number rate limits.
     */
    private function refuseUnknown(string $phone): never
    {
        $key = 'sign-in-failures:'.LibyanPhone::key($phone);

        if (RateLimiter::tooManyAttempts($key, RecordSignInFailure::MAX_FAILURES)) {
            throw new AccountLocked(max(1, (int) ceil(RateLimiter::availableIn($key) / 60)));
        }

        $failures = RateLimiter::hit($key, RecordSignInFailure::LOCK_MINUTES * 60);

        if ($failures >= RecordSignInFailure::MAX_FAILURES) {
            throw new AccountLocked(RecordSignInFailure::LOCK_MINUTES);
        }

        throw new InvalidCredentials(RecordSignInFailure::MAX_FAILURES - $failures);
    }
}
