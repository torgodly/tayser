<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Organizations\OrganizationType;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Bank staff scoped to their own bank: another bank's records do not exist for them (404).
 */
trait ScopesBankActors
{
    protected function worksAtBank(User $actor, int $bankId): bool
    {
        return $actor->organization_type === OrganizationType::Bank->value && $actor->organization_id === $bankId;
    }

    protected function bankStaff(User $actor, int $bankId, BankPermission ...$permissions): Response
    {
        if (! $this->worksAtBank($actor, $bankId)) {
            return Response::denyAsNotFound();
        }

        $allowed = array_filter($permissions, fn (BankPermission $permission): bool => $actor->hasPermissionTo($permission)) !== [];

        return $actor->isActive() && $allowed ? Response::allow() : Response::deny();
    }
}
