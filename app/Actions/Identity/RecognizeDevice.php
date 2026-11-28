<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Models\TrustedDevice;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Finds the user's unexpired trusted device for a device-cookie token. Read-only; a successful
 * sign-in records that the device was seen (CompleteSignIn).
 */
class RecognizeDevice
{
    use AsAction;

    public function handle(User $user, ?string $token): ?TrustedDevice
    {
        if ($token === null || $token === '') {
            return null;
        }

        return $user->trustedDevices()
            ->where('fingerprint_hash', TrustedDevice::hashToken($token))
            ->activeAt(now())
            ->first();
    }
}
