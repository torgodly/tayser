<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Identity\SyncPermissionCatalogue;
use Illuminate\Database\Seeder;

/**
 * Every environment: the permission catalogue and the role templates from ADR 0001.
 */
class PermissionCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        SyncPermissionCatalogue::run();
    }
}
