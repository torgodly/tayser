<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\SecurityEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Sets a new password after a verified reset code: unlocks the account (audited as `unlocked`), signs out every
 * session and forgets every trusted device, audits, and notifies the administrators.
 */
class ResetPassword
{
    use AsAction;

    public function handle(User $user, string $password): User
    {
        DB::transaction(function () use ($user, $password): void {
            $wasLocked = $user->isLocked(now());
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                'failed_sign_in_attempts' => 0,
                'locked_until' => null,
            ])->save();

            $user->trustedDevices()->delete();
            EndUserSessions::run($user);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::PasswordReset,
                actor: $user,
                organization: $user->organization,
                subject: $user,
                after: ['unlocked' => $wasLocked],
            ));
        });

        NotifyOrganizationAdministrators::run($user, SecurityEvent::PasswordReset);

        return $user;
    }
}
