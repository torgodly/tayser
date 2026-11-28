<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\SecurityEvent;
use App\Models\User;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Counts one failed proof of identity (a wrong password, or a wrong or used-up sign-in or reset
 * code) against the account. The 5th failure locks it for 15 minutes, audits the lock, texts
 * the user and notifies the administrators (ADR 0003 §5). Returns whether this failure locked it.
 */
class RecordSignInFailure
{
    use AsAction;

    public const int MAX_FAILURES = 5;

    public const int LOCK_MINUTES = 15;

    public function __construct(private readonly SmsGateway $sms) {}

    public function handle(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $failures = $locked->failed_sign_in_attempts + 1;

            if ($failures < self::MAX_FAILURES) {
                $locked->forceFill(['failed_sign_in_attempts' => $failures])->save();

                return false;
            }

            $locked->forceFill(['failed_sign_in_attempts' => 0, 'locked_until' => now()->addMinutes(self::LOCK_MINUTES)])->save();
            $this->announce($locked);

            return true;
        });
    }

    private function announce(User $user): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::AccountLocked,
            actor: null,
            organization: $user->organization,
            subject: $user,
            after: ['locked_until' => $user->locked_until?->toIso8601String()],
        ));

        NotifyOrganizationAdministrators::run($user, SecurityEvent::AccountLocked);

        DB::afterCommit(fn () => $this->sms->send($user->phone, __('identity.sms.locked', [
            'minutes' => self::LOCK_MINUTES,
        ], $user->preferredLocale())));
    }
}
