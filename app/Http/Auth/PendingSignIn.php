<?php

declare(strict_types=1);

namespace App\Http\Auth;

use App\Enums\Identity\Portal;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * A sign-in whose password was right but whose device still needs the SMS code. Kept in the
 * session for the code's lifetime; nothing is signed in until the code is confirmed.
 */
final readonly class PendingSignIn
{
    private const string KEY = 'auth.pending_sign_in';

    public function __construct(public User $user, public Portal $portal, public OtpChallenge $challenge) {}

    public function store(Session $session): void
    {
        $session->put(self::KEY, [
            'user' => $this->user->id,
            'portal' => $this->portal->value,
            'challenge' => $this->challenge->id,
        ]);
    }

    /**
     * The pending sign-in for this portal, or null when there is none (or it was for another portal).
     */
    public static function find(Session $session, Portal $portal): ?self
    {
        $pending = $session->get(self::KEY);

        if (! is_array($pending) || ($pending['portal'] ?? null) !== $portal->value) {
            return null;
        }

        $user = User::query()->find($pending['user'] ?? null);
        $challenge = OtpChallenge::query()->find($pending['challenge'] ?? null);

        return $user instanceof User && $challenge instanceof OtpChallenge ? new self($user, $portal, $challenge) : null;
    }

    public function withChallenge(OtpChallenge $challenge): self
    {
        return new self($this->user, $this->portal, $challenge);
    }

    public static function forget(Session $session): void
    {
        $session->forget(self::KEY);
    }
}
