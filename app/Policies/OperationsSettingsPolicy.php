<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Organizations\OrganizationType;
use App\Models\User;
use App\Settings\OperationsSettings;
use Illuminate\Auth\Access\Response;

/**
 * The operations settings (ADR 0006 «Operations settings»): only an active Tayser team member
 * holding `admin.operations_settings.manage` (the general manager) changes them. Merchant and
 * bank staff never do.
 */
class OperationsSettingsPolicy
{
    public function update(User $actor, OperationsSettings $settings): Response
    {
        $allowed = $actor->organization_type === OrganizationType::Tayser->value
            && $actor->isActive()
            && $actor->hasPermissionTo(AdminPermission::OperationsSettingsManage);

        return $allowed ? Response::allow() : Response::deny();
    }
}
