<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Records a successful staff sign-in: last login time and an audit entry naming the device.
 */
class CompleteSignIn
{
    use AsAction;

    public function handle(User $user, TrustedDevice $device): User
    {
        return DB::transaction(function () use ($user, $device): User {
            $user->forceFill(['last_login_at' => now()])->save();
            $device->forceFill(['last_seen_at' => now()])->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::SignedIn,
                actor: $user,
                organization: $user->organization,
                subject: $user,
                after: ['device' => $device->public_id],
            ));

            return $user;
        });
    }
}
