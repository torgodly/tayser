<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Data\Identity\IssuedDeviceToken;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\SecurityEvent;
use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Trusts the browser a user just confirmed with an SMS code, audits it and notifies the
 * organization's administrators of the new-device sign-in.
 */
class TrustDevice
{
    use AsAction;

    public function handle(User $user, string $userAgent, ?string $ipAddress): IssuedDeviceToken
    {
        $token = Str::random(64);

        $device = DB::transaction(function () use ($user, $userAgent, $ipAddress, $token): TrustedDevice {
            $device = $user->trustedDevices()->create([
                'fingerprint_hash' => TrustedDevice::hashToken($token),
                'name' => Str::limit($userAgent === '' ? 'Unknown browser' : $userAgent, 120, ''),
                'ip_address' => $ipAddress,
                'first_seen_at' => now(),
                'last_seen_at' => now(),
                'expires_at' => now()->addDays(TrustedDevice::LIFETIME_DAYS),
            ]);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::DeviceTrusted,
                actor: $user,
                organization: $user->organization,
                subject: $device,
                after: ['name' => $device->name],
            ));

            return $device;
        });

        NotifyOrganizationAdministrators::run($user, SecurityEvent::NewDeviceSignIn);

        return new IssuedDeviceToken($device, $token);
    }
}
