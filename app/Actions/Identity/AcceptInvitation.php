<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\UserStatus;
use App\Exceptions\Identity\InvitationUnavailable;
use App\Http\Portals\PortalContext;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Accepts an invitation once: the invited user sets a password, becomes active and gets the
 * invited role. Used or expired links, and invitees that are no longer `invited` (suspended,
 * already active), are refused.
 */
class AcceptInvitation
{
    use AsAction;

    public function handle(Invitation $invitation, string $password): User
    {
        return DB::transaction(function () use ($invitation, $password): User {
            $locked = Invitation::query()->lockForUpdate()->findOrFail($invitation->id);

            $user = User::query()->lockForUpdate()->findOrFail($locked->user_id);

            // A suspended (or already active) invitee is never re-activated by an old link.
            if (! $locked->isUsable(now()) || $user->status !== UserStatus::Invited) {
                throw new InvitationUnavailable;
            }

            $locked->forceFill(['accepted_at' => now()])->save();

            $user->forceFill(['password' => $password, 'status' => UserStatus::Active])->save();

            $role = collect($user->portal()->roles())->firstOrFail(fn ($role): bool => $role->roleName() === $locked->role);
            $user->assignStaffRole($role);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::InvitationAccepted,
                actor: $user,
                organization: $user->organization,
                subject: $locked,
                after: ['role' => $locked->role],
            ));

            return $user;
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['password' => ['required', 'string', 'confirmed', Password::defaults()]];
    }

    public function asController(ActionRequest $request, string $token): RedirectResponse
    {
        $portal = PortalContext::of($request);
        $invitation = FindInvitation::run($portal, $token);

        $this->handle($invitation, $request->string('password')->toString());

        return redirect()->route($portal->route('login'))->with('status', 'invitation_accepted');
    }
}
