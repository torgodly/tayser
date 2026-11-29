<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Enums\Governance\ApprovalAbility;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Portal;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared rules of platform-policy changes: no subject, proposed and decided inside Tayser, each
 * step guarded by one admin permission.
 */
abstract readonly class PlatformPolicyHandler
{
    use IgnoresClosedProposals;

    abstract protected function proposePermission(): AdminPermission;

    abstract protected function approvePermission(): AdminPermission;

    public function authorize(ApprovalAbility $ability, User $actor, ?Model $subject, ApprovalPayload $payload): bool
    {
        $permission = $ability === ApprovalAbility::Request ? $this->proposePermission() : $this->approvePermission();

        return $subject === null && $actor->portal() === Portal::Admin && $actor->hasPermissionTo($permission);
    }

    public function approverOrganization(User $requester, ?Model $subject): Merchant|Bank|TayserOrganization
    {
        return $requester->organization;
    }
}
