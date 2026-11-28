<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/*
| Roles are only ever assigned through User::assignStaffRole(), which writes the user's own
| organization as the permission team; that invariant is what lets role reads stay correct
| under eager loading (ADR 0005 §1). Roles get their permissions only from the catalogue sync.
*/

test('roles and direct permissions are only granted through the staff-role helper', function (): void {
    $calls = '/->(assignRole|syncRoles|removeRole|givePermissionTo|syncPermissions|revokePermissionTo)\(/';
    $allowed = [
        'app/Models/Concerns/HasOrganizationRoles.php' => ['syncRoles'],
        'app/Actions/Identity/SyncPermissionCatalogue.php' => ['syncPermissions'],
    ];
    $root = dirname(__DIR__, 2);
    $violations = [];

    foreach (Finder::create()->files()->in([$root.'/app', $root.'/database', $root.'/routes'])->name('*.php') as $file) {
        $path = str_replace($root.'/', '', $file->getRealPath());
        preg_match_all($calls, $file->getContents(), $matches);

        foreach (array_diff($matches[1], $allowed[$path] ?? []) as $method) {
            $violations[] = "{$path} calls {$method}()";
        }
    }

    expect($violations)->toBe([]);
})->group('arch');
