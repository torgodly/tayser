<?php

declare(strict_types=1);

namespace App\Http\Auth;

use App\Data\Identity\ResetCodeDispatch;
use App\Enums\Identity\Portal;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Support\Phone\LibyanPhone;
use Illuminate\Contracts\Session\Session;

/**
 * A password reset in progress, kept in the session. It exists for unknown numbers too (with
 * no challenge), so every number sees the same pages and answers.
 */
final class PendingPasswordReset
{
    private const string KEY = 'auth.pending_password_reset';

    /** Minutes the user has to choose a new password after the code is confirmed. */
    public const int VERIFIED_FOR_MINUTES = 10;

    /**
     * @param  array{portal: string, phone: string, challenge: int|null, resend_at: int, attempts: int, verified_at: int|null}  $state
     */
    private function __construct(private array $state) {}

    public static function start(Session $session, Portal $portal, string $phone, ResetCodeDispatch $dispatch): void
    {
        $session->put(self::KEY, [
            'portal' => $portal->value,
            'phone' => $phone,
            'challenge' => $dispatch->challenge?->id,
            'resend_at' => $dispatch->resendAvailableAt->getTimestamp(),
            'attempts' => 0,
            'verified_at' => null,
        ]);
    }

    public static function find(Session $session, Portal $portal): ?self
    {
        $state = $session->get(self::KEY);

        if (! is_array($state) || ($state['portal'] ?? null) !== $portal->value) {
            return null;
        }

        return new self([
            'portal' => $portal->value,
            'phone' => is_string($state['phone'] ?? null) ? $state['phone'] : '',
            'challenge' => is_int($state['challenge'] ?? null) ? $state['challenge'] : null,
            'resend_at' => is_int($state['resend_at'] ?? null) ? $state['resend_at'] : 0,
            'attempts' => is_int($state['attempts'] ?? null) ? $state['attempts'] : 0,
            'verified_at' => is_int($state['verified_at'] ?? null) ? $state['verified_at'] : null,
        ]);
    }

    public function challenge(): ?OtpChallenge
    {
        return $this->state['challenge'] === null ? null : OtpChallenge::query()->find($this->state['challenge']);
    }

    /**
     * The account being reset; only ever set once its code was confirmed.
     */
    public function user(): ?User
    {
        $challenge = $this->challenge();

        return $challenge === null ? null : User::query()->where('phone', $challenge->phone->formatE164())->first();
    }

    /**
     * Seconds until a new code may be requested; the same clock for every number.
     */
    public function secondsUntilResend(): int
    {
        return max(0, $this->state['resend_at'] - now()->getTimestamp());
    }

    public function maskedPhone(): string
    {
        $phone = LibyanPhone::parse($this->state['phone']);

        return $phone === null ? '*** ****' : LibyanPhone::maskCodeTarget($phone);
    }

    public function phone(): string
    {
        return $this->state['phone'];
    }

    public function recordFailedAttempt(Session $session): int
    {
        $this->state['attempts']++;
        $session->put(self::KEY, $this->state);

        return max(0, OtpChallenge::MAX_ATTEMPTS - $this->state['attempts']);
    }

    public function markVerified(Session $session): void
    {
        $this->state['verified_at'] = now()->getTimestamp();
        $session->put(self::KEY, $this->state);
    }

    public function isVerified(): bool
    {
        return $this->state['verified_at'] !== null
            && now()->getTimestamp() - $this->state['verified_at'] <= self::VERIFIED_FOR_MINUTES * 60;
    }

    public static function forget(Session $session): void
    {
        $session->forget(self::KEY);
    }
}
