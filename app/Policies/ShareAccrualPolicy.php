<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\Portal;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * The Tayser-share statement is seen by the merchant's own finance staff and by Tayser finance
 * (rules.md R5.4); for anyone else the merchant's statement does not exist (404).
 */
class ShareAccrualPolicy
{
    public function viewStatement(User $actor, Merchant $merchant): Response
    {
        $permission = match (true) {
            $actor->portal() === Portal::Admin => AdminPermission::FinanceManage,
            $actor->belongsToOrganization($merchant) => MerchantPermission::FinanceView,
            default => null,
        };

        if ($permission === null) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo($permission) ? Response::allow() : Response::deny();
    }
}
