<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Models\TrustedDevice;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Finds the user's trusted device for a device-cookie token and records that it was seen.
 */
class RecognizeDevice
{
    use AsAction;

    public function handle(User $user, ?string $token): ?TrustedDevice
    {
        if ($token === null || $token === '') {
            return null;
        }

        $device = $user->trustedDevices()->where('fingerprint_hash', TrustedDevice::hashToken($token))->first();
        $device?->forceFill(['last_seen_at' => now()])->save();

        return $device;
    }
}
