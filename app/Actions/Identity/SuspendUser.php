<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\UserStatus;
use App\Exceptions\Identity\CannotSuspendSelf;
use App\Exceptions\Identity\LastAdministrator;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Suspends a staff member and signs them out everywhere. The last active user who can manage
 * an organization's staff can never be suspended (docs/domain.md §8.7).
 */
class SuspendUser
{
    use AsAction;

    public function handle(User $actor, User $target, string $reason): User
    {
        Gate::forUser($actor)->authorize('suspend', $target);

        if ($actor->is($target)) {
            throw new CannotSuspendSelf;
        }

        DB::transaction(function () use ($actor, $target, $reason): void {
            $administrators = $target->organization->users()
                ->where('status', UserStatus::Active)
                ->holdingPermission($target->portal()->manageUsersPermission())
                ->lockForUpdate()
                ->pluck('id');

            if ($administrators->contains($target->id) && $administrators->count() === 1) {
                throw new LastAdministrator;
            }

            $before = $target->status;
            $target->fill(['status' => UserStatus::Suspended]);
            $target->forceFill(['suspended_at' => now(), 'suspension_reason' => $reason]);
            $target->suspendedBy()->associate($actor)->save();

            EndUserSessions::run($target);
            $this->audit($actor, $target, $reason, $before);
        });

        return $target;
    }

    private function audit(User $actor, User $target, string $reason, UserStatus $before): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::UserSuspended,
            actor: $actor,
            organization: $target->organization,
            subject: $target,
            reason: $reason,
            before: ['status' => $before->value],
            after: ['status' => UserStatus::Suspended->value],
        ));
    }
}
