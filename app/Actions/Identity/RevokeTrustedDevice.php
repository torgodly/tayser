<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\TrustedDevice;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Forgets one trusted browser (too many wrong passwords on it): its next sign-in needs a code.
 */
class RevokeTrustedDevice
{
    use AsAction;

    public function handle(TrustedDevice $device): void
    {
        $user = $device->user;

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::DeviceTrustRevoked,
            actor: null,
            organization: $user->organization,
            subject: $user,
            after: ['device' => $device->public_id, 'name' => $device->name],
        ));

        $device->delete();
    }
}
