<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Contracts\StaffRole;
use App\Data\Identity\IssuedInvitation;
use App\Data\Identity\StaffInvitation;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Portal;
use App\Exceptions\Identity\InvitationNotAllowed;
use App\Models\User;
use BackedEnum;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Invites a staff member into the inviter's organization within the inviter's reach (role matrix,
 * permission subset, branch); IssueStaffInvitation creates the user and the 7-day link.
 */
class InviteUser
{
    use AsAction;

    public function handle(User $inviter, StaffInvitation $data): IssuedInvitation
    {
        Gate::forUser($inviter)->authorize('invite', User::class);
        $this->ensureWithinReach($inviter, $data);

        return IssueStaffInvitation::run($inviter->organization, $data, $inviter, $inviter->preferredLocale());
    }

    private function ensureWithinReach(User $inviter, StaffInvitation $data): void
    {
        if (! $this->mayGrant($inviter->staffRole(), $data->role)) {
            throw InvitationNotAllowed::roleOutOfReach();
        }

        $needsBranch = $inviter->portal() === Portal::Merchant && $data->role !== MerchantRole::Owner;

        if ($needsBranch && $data->branch === null) {
            throw InvitationNotAllowed::branchRequired();
        }

        $branchAllowed = $data->branch === null
            || ($needsBranch && $data->branch->merchant_id === $inviter->organization_id
                && ($inviter->branch_id === null || $inviter->branch_id === $data->branch->id));

        if (! $branchAllowed) {
            throw InvitationNotAllowed::branchOutOfReach();
        }
    }

    /**
     * The inviter's role must list the role as invitable, and may never hand out a permission
     * it does not hold itself (no escalation past maker-checker).
     */
    private function mayGrant(?StaffRole $inviterRole, StaffRole $invited): bool
    {
        if ($inviterRole === null || ! in_array($invited, $inviterRole->invitableRoles(), true)) {
            return false;
        }

        return array_diff(
            array_map(fn (BackedEnum $permission): string|int => $permission->value, $invited->permissions()),
            array_map(fn (BackedEnum $permission): string|int => $permission->value, $inviterRole->permissions()),
        ) === [];
    }
}
