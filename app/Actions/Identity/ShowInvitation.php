<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Http\Portals\PortalContext;
use App\Models\Invitation;
use App\Support\Phone\LibyanPhone;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The invitation page: who invites, the role and branch, and the expiry; or the
 * "invitation unavailable" page when the link was used or has expired.
 */
class ShowInvitation
{
    use AsAction;

    /**
     * @return array{organization: string, role: string, branch: string|null, phone: string, expires_at: string, inviter: array{name: string, role: string|null}}|null
     */
    public function handle(Invitation $invitation): ?array
    {
        if (! $invitation->isUsable(now())) {
            return null;
        }

        $invitation->loadMissing(['organization', 'branch', 'invitedBy']);

        return [
            'organization' => $invitation->organization->displayName(),
            'role' => $invitation->role,
            'branch' => $invitation->branch?->name,
            'phone' => LibyanPhone::mask($invitation->phone),
            'expires_at' => $invitation->expires_at->toIso8601String(),
            'inviter' => ['name' => $invitation->invitedBy->name, 'role' => $invitation->invitedBy->staffRole()?->roleName()],
        ];
    }

    public function asController(ActionRequest $request, string $token): Response
    {
        $portal = PortalContext::of($request);
        $invitation = FindInvitation::run($portal, $token);
        $details = $this->handle($invitation);

        if ($details === null) {
            return Inertia::render("{$portal->value}/auth/invitation-unavailable", [
                'reason' => $invitation->isAccepted() ? 'accepted' : 'expired',
            ]);
        }

        return Inertia::render("{$portal->value}/auth/accept-invitation", ['token' => $token, 'invitation' => $details]);
    }
}
