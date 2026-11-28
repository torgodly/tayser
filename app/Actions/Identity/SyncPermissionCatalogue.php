<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\Portal;
use App\Support\Permissions\PermissionTeam;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates every catalogue permission and every staff role as a global role template with
 * exactly its catalogue permissions. Idempotent: safe to run on every deploy.
 */
class SyncPermissionCatalogue
{
    use AsAction;

    private const string GUARD = 'web';

    public function handle(): void
    {
        PermissionTeam::using(null, fn () => DB::transaction(function (): void {
            foreach (Portal::cases() as $portal) {
                foreach ($portal->permissions() as $permission) {
                    Permission::findOrCreate($permission, self::GUARD);
                }

                foreach ($portal->roles() as $role) {
                    Role::findOrCreate($role->roleName(), self::GUARD)->syncPermissions($role->permissions());
                }
            }
        }));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
