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
use InvalidArgumentException;

/**
 * Shared rules of changes to one merchant decided inside Tayser (admin-web.md §1.2): the merchant is
 * the subject, operations propose and the general manager approves, each step guarded by one admin
 * permission.
 */
abstract readonly class MerchantApprovalHandler
{
    use IgnoresClosedProposals;

    abstract protected function proposePermission(): AdminPermission;

    abstract protected function approvePermission(): AdminPermission;

    public function authorize(ApprovalAbility $ability, User $actor, ?Model $subject, ApprovalPayload $payload): bool
    {
        $permission = $ability === ApprovalAbility::Request ? $this->proposePermission() : $this->approvePermission();

        return $subject instanceof Merchant && $actor->portal() === Portal::Admin && $actor->hasPermissionTo($permission);
    }

    public function approverOrganization(User $requester, ?Model $subject): Merchant|Bank|TayserOrganization
    {
        return $requester->organization;
    }

    protected function merchant(?Model $subject): Merchant
    {
        return $subject instanceof Merchant ? $subject : throw new InvalidArgumentException('Expected a merchant.');
    }
}
