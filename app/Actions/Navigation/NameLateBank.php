<?php

declare(strict_types=1);

namespace App\Actions\Navigation;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Models\Bank;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The first late bank's name for the admin «<bank> · الربط متأخر» shortcut, for users who may open المصارف.
 */
class NameLateBank
{
    use AsAction;

    public function handle(User $user): ?string
    {
        if (! $user->hasPermissionTo(AdminPermission::BanksView)) {
            return null;
        }

        $name = Bank::query()->linkLate()->orderBy('name')->value('name');

        return is_string($name) ? $name : null;
    }
}
