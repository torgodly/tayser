<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Portal;
use App\Enums\Identity\SecurityEvent;
use App\Exceptions\Identity\AccountLocked;
use App\Exceptions\Identity\AccountUnavailable;
use App\Exceptions\Identity\InvalidCredentials;
use App\Exceptions\Identity\WrongPortal;
use App\Models\User;
use App\Support\Phone\LibyanPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Checks a staff member's phone and password for one portal, with an account lockout after
 * 5 failures for 15 minutes (ADR 0003 §5). Unknown numbers get the same answers and timing,
 * so the form never reveals which numbers are registered.
 */
class AuthenticateStaff
{
    use AsAction;

    public const int MAX_FAILURES = 5;

    public const int LOCK_MINUTES = 15;

    /** A real bcrypt hash, so unknown numbers cost the same time as known ones. */
    private const string DUMMY_HASH = '$2y$12$u7k7aIi0JdUZ6ri7SH9ds.kEl63AiIIGdJFMuguUmIQCzqgCtWzZu';

    public function handle(Portal $portal, string $phone, string $password): User
    {
        $number = LibyanPhone::parse($phone);
        $user = $number === null ? null : User::query()->where('phone', $number->formatE164())->first();

        if ($user === null) {
            Hash::check($password, self::DUMMY_HASH);

            $this->refuseUnknown($phone);
        }

        $this->verifyPassword($user, $password);

        if (! $user->isActive()) {
            throw new AccountUnavailable;
        }

        if ($user->portal() !== $portal) {
            throw new WrongPortal;
        }

        return $user;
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

            if ($locked->password !== null && Hash::check($password, $locked->password)) {
                $locked->forceFill(['failed_sign_in_attempts' => 0, 'locked_until' => null])->save();

                return 'ok';
            }

            return $this->recordFailure($locked);
        });

        $user->refresh();

        match ($outcome) {
            'ok' => null,
            'locked' => throw new AccountLocked($this->minutesLeft($user)),
            'failed' => throw new InvalidCredentials(self::MAX_FAILURES - $user->failed_sign_in_attempts),
            default => $this->lockedNow($user),
        };
    }

    private function recordFailure(User $user): string
    {
        $failures = $user->failed_sign_in_attempts + 1;

        if ($failures < self::MAX_FAILURES) {
            $user->forceFill(['failed_sign_in_attempts' => $failures])->save();

            return 'failed';
        }

        $user->forceFill(['failed_sign_in_attempts' => 0, 'locked_until' => now()->addMinutes(self::LOCK_MINUTES)])->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::AccountLocked,
            actor: null,
            organization: $user->organization,
            subject: $user,
            after: ['locked_until' => $user->locked_until?->toIso8601String()],
        ));

        return 'locked_now';
    }

    private function lockedNow(User $user): never
    {
        NotifyOrganizationAdministrators::run($user, SecurityEvent::AccountLocked);

        throw new AccountLocked(self::LOCK_MINUTES);
    }

    /**
     * Mirrors the lockout for numbers with no account, counted in the cache instead of the database.
     */
    private function refuseUnknown(string $phone): never
    {
        $key = 'sign-in-failures:'.hash('sha256', $phone);

        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILURES)) {
            throw new AccountLocked(max(1, (int) ceil(RateLimiter::availableIn($key) / 60)));
        }

        $failures = RateLimiter::hit($key, self::LOCK_MINUTES * 60);

        if ($failures >= self::MAX_FAILURES) {
            throw new AccountLocked(self::LOCK_MINUTES);
        }

        throw new InvalidCredentials(self::MAX_FAILURES - $failures);
    }

    private function minutesLeft(User $user): int
    {
        return max(1, (int) ceil(now()->diffInSeconds($user->locked_until, false) / 60));
    }
}
